#!/usr/bin/env python3
"""Restore a verified Epigraphy handoff into three new MySQL 5.7 schemas."""

import argparse
import gzip
import hashlib
import json
import re
import subprocess
from pathlib import Path


WORKING = "epigraphy_full_20261206"
FROZEN = WORKING + "_source"
VIEWS = WORKING + "_view"
MEDIA_CHECKS = {
    ("file", "chk_file_single_source"),
    ("inscription_media", "chk_inscription_media_role"),
}


def identifier(name):
    if not re.fullmatch(r"[a-zA-Z0-9_]{1,64}", name):
        raise ValueError(f"Invalid SQL identifier: {name}")
    return f"`{name}`"


def verified_file(directory, name, expected_sha256):
    data = (directory / name).read_bytes()
    if hashlib.sha256(data).hexdigest() != expected_sha256:
        raise ValueError(f"Checksum mismatch: {name}")
    return data


def media_checks(dump):
    tables = re.finditer(r"^CREATE TABLE `([^\x60]+)` \([\s\S]*?^\) ENGINE=[^\n]+;", dump, re.M)
    checks = [
        (table[1], check[1], check[2])
        for table in tables
        for check in re.finditer(r"^  CONSTRAINT `([^\x60]+)` CHECK \(([^\n]+)\)$", table[0], re.M)
    ]
    if len(checks) != len(MEDIA_CHECKS) or {(table, name) for table, name, _ in checks} != MEDIA_CHECKS:
        raise ValueError("Unexpected media CHECK constraints in the working snapshot")
    return checks


def adapt_views(sql, schemas):
    sql, count = re.subn(
        r"regexp_like\((concat\(.*?\)),('(?:[^']|'')*'),'c'\)",
        r"(\1 REGEXP BINARY \2)",
        sql,
        flags=re.I,
    )
    if count != 1 or re.search(r"\bregexp_like\s*\(", sql, re.I):
        raise ValueError("Unexpected REGEXP_LIKE expressions in the handoff views")
    return re.sub(
        r"`(" + "|".join(re.escape(name) for name in sorted(schemas, key=len, reverse=True)) + r")`\.",
        lambda match: identifier(schemas[match[1]]) + ".",
        sql,
    )


def run_mysql(command, sql, schema=None):
    args = command + ([f"--database={schema}"] if schema else [])
    output = subprocess.run(args, input=sql, encoding="utf-8", stdout=subprocess.PIPE, stderr=subprocess.PIPE)
    if output.returncode:
        raise RuntimeError(output.stderr.strip())
    return output.stdout.strip()


def install_media_checks(command, schema, checks):
    for table, name, expression in checks:
        table_sql = identifier(table)
        if run_mysql(command, f"SELECT COUNT(*) FROM {table_sql} WHERE NOT ({expression});", schema) != "0":
            raise ValueError(f"Existing rows fail {name}")
        row_expression = re.sub(r"`([a-zA-Z0-9_]+)`", r"NEW.`\1`", expression)
        for operation in ("INSERT", "UPDATE"):
            trigger = identifier(f"{name}_{operation.lower()}")
            sql = f"""DELIMITER $$
CREATE TRIGGER {trigger} BEFORE {operation} ON {table_sql}
FOR EACH ROW BEGIN
    IF NOT ({row_expression}) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '{name}';
    END IF;
END$$
DELIMITER ;
"""
            run_mysql(command, sql, schema)


def verify_tables(command, schema, expected_counts):
    actual_tables = run_mysql(command, "SHOW TABLES;", schema).splitlines()
    if set(actual_tables) != set(expected_counts):
        raise ValueError(f"Unexpected tables in {schema}")
    counts = run_mysql(
        command,
        "\n".join(f"SELECT COUNT(*) FROM {identifier(table)};" for table in expected_counts),
        schema,
    ).splitlines()
    if len(counts) != len(expected_counts):
        raise ValueError(f"Incomplete row counts in {schema}")
    for table, count in zip(expected_counts, counts):
        if int(count) != expected_counts[table]:
            raise ValueError(f"Unexpected row count in {schema}.{table}")


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("handoff_database", type=Path, help="directory with the handoff manifest, dumps and views")
    parser.add_argument("--schema-prefix", required=True, help="name for the new working schema")
    parser.add_argument("--defaults-file", type=Path, required=True, help="MySQL client options and credentials")
    parser.add_argument("--mysql-bin", default="mysql", help="path to the MySQL client executable")
    args = parser.parse_args()

    schemas = {
        WORKING: args.schema_prefix,
        FROZEN: args.schema_prefix + "_source",
        VIEWS: args.schema_prefix + "_view",
    }

    try:
        for schema in schemas.values():
            identifier(schema)
        directory = args.handoff_database
        manifest = json.loads((directory / "database-manifest.json").read_text(encoding="utf-8"))
        dumps = {}
        for source in (WORKING, FROZEN):
            entry = manifest["databases"][source]
            dumps[source] = gzip.decompress(verified_file(directory, entry["file"], entry["sha256"])).decode("utf-8")
        entry = manifest["views"]
        views = adapt_views(verified_file(directory, entry["file"], entry["sha256"]).decode("utf-8"), schemas)
        checks = media_checks(dumps[WORKING])
        command = [
            args.mysql_bin, f"--defaults-file={args.defaults_file.resolve()}", "--batch",
            "--skip-column-names", "--default-character-set=utf8mb4",
        ]
        if not re.match(r"^5\.7\.", run_mysql(command, "SELECT VERSION();")):
            raise ValueError("The target server must be MySQL 5.7")
        names = ", ".join(f"'{schema}'" for schema in schemas.values())
        existing = run_mysql(command, f"SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME IN ({names});")
        if existing:
            raise ValueError(f"Choose a new schema prefix. Already present: {', '.join(existing.splitlines())}")
        for schema in schemas.values():
            run_mysql(command, f"CREATE DATABASE {identifier(schema)} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;")
        for source, dump in dumps.items():
            run_mysql(command, dump, schemas[source])
            counts = manifest["databases"][source]["inventory"]["row_counts"]
            verify_tables(command, schemas[source], counts)
            print(f"{schemas[source]}: row counts verified for {len(counts)} tables", flush=True)

        install_media_checks(command, schemas[WORKING], checks)
        run_mysql(command, views, schemas[VIEWS])
        view_names = run_mysql(command, "SHOW FULL TABLES WHERE Table_type = 'VIEW';", schemas[VIEWS]).splitlines()
        if len(view_names) != entry["count"]:
            raise ValueError(f"Unexpected number of views in {schemas[VIEWS]}")
        run_mysql(
            command,
            "\n".join(f"SELECT 1 FROM {identifier(line.split()[0])} LIMIT 1;" for line in view_names),
            schemas[VIEWS],
        )
        print(f"{schemas[VIEWS]}: {len(view_names)} views readable; four media triggers installed")
    except (OSError, KeyError, ValueError, RuntimeError) as error:
        parser.exit(1, f"Import failed: {error}\n")


if __name__ == "__main__":
    main()
