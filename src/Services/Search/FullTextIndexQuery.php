<?php

declare(strict_types=1);

namespace App\Services\Search;

/** Current Russian fields and the existing frozen localization sources. */
final class FullTextIndexQuery
{
    public static function sql(): string
    {
        return <<<'SQL'
SELECT
  inscription.id,
    CONCAT_WS(' ',
    inscription.conventional_date,
    inscription.historical_date,
    inscription.comment,
    inscription.date_explanation,
    inscription.place_on_carrier,
    inscription.description,
    inscription.date_in_text,
    inscription.non_stratigraphical_date,
    inscription.origin,
    carrier.find_circumstances,
    carrier.characteristics,
    carrier.individual_name,
    carrier.stratigraphical_date,
    carrier.material_description,
    carrier.carrier_history,
    carrier.storage_localization,
    interpretation_content.content,
    localized_inscription.content,
    localized_carrier.content,
    localized_zero_row.content,
    localized_interpretation.content
  ) AS content
FROM inscription
LEFT JOIN carrier ON inscription.carrier_id = carrier.id
LEFT JOIN zero_row ON inscription.zero_row_id = zero_row.id
LEFT JOIN (
    SELECT i.inscription_id,
           GROUP_CONCAT(
               CONCAT_WS(' ',
                   i.text,
                   i.translation,
                   i.transliteration,
                   i.reconstruction,
                   i.normalization,
                   i.interpretation_comment
               )
               SEPARATOR ' '
           ) AS content
    FROM interpretation i
    GROUP BY i.inscription_id
) interpretation_content ON interpretation_content.inscription_id = inscription.id
LEFT JOIN (
    SELECT target_id, GROUP_CONCAT(value SEPARATOR ' ') AS content
    FROM localized_text
    WHERE target_type = 'inscription' AND locale = 'en'
    GROUP BY target_id
) localized_inscription ON localized_inscription.target_id = inscription.id
LEFT JOIN (
    SELECT target_id, GROUP_CONCAT(value SEPARATOR ' ') AS content
    FROM localized_text
    WHERE target_type = 'carrier' AND locale = 'en'
    GROUP BY target_id
) localized_carrier ON localized_carrier.target_id = carrier.id
LEFT JOIN (
    SELECT target_id, GROUP_CONCAT(value SEPARATOR ' ') AS content
    FROM localized_text
    WHERE target_type = 'zero_row' AND locale = 'en'
    GROUP BY target_id
) localized_zero_row ON localized_zero_row.target_id = zero_row.id
LEFT JOIN (
    SELECT i.inscription_id, GROUP_CONCAT(lt.value SEPARATOR ' ') AS content
    FROM localized_text lt
    INNER JOIN interpretation i ON i.id = lt.target_id
    WHERE lt.target_type = 'interpretation' AND lt.locale = 'en'
    GROUP BY i.inscription_id
) localized_interpretation ON localized_interpretation.inscription_id = inscription.id
SQL;
    }
}
