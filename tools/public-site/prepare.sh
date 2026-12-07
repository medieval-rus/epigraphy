#!/bin/sh
set -eu

project=$(CDPATH= cd -- "$(dirname -- "$0")/../.." && pwd)
# The frozen reader needs the production entity mappings, including ZeroRow.
base=aa12ffac5317066c16a54de7091fbd58d28357f5
if [ "$#" -ne 1 ]; then
    printf '%s\n' 'Usage: sh tools/public-site/prepare.sh NEW_DIRECTORY' >&2
    exit 2
fi
target=$1
git -C "$project" cat-file -e "$base^{commit}"
stylesheets="$project/tools/epidoc-stylesheets"
stylesheet_commit=$(git -C "$project" rev-parse "$base:tools/epidoc-stylesheets")
if [ "$(git -C "$stylesheets" rev-parse HEAD)" != "$stylesheet_commit" ]; then
    printf '%s\n' 'Check out the pinned EpiDoc Stylesheets submodule before preparing the public site.' >&2
    exit 1
fi
mkdir -- "$target"
# Stage the archive before extraction so a failed git archive cannot appear successful.
archive="$target/.base.tar"
git -C "$project" archive --output="$archive" "$base"
tar -xf "$archive" -C "$target"
rm -- "$archive"
cp -R "$project/tools/public-site/overlay/." "$target/"

for file in \
    src/Controller/InscriptionController.php \
    src/Controller/LocalMediaController.php \
    src/DataStorage/LocalMediaStorage.php \
    src/FilterableTable/Filter/Parameter/FullTextFilterParameter.php \
    src/Services/Epigraphy/RussianCardData.php \
    src/Services/Epigraphy/Bibliography/LiteratureList.php \
    src/Services/Epigraphy/ReadingGroups.php \
    src/Services/Epigraphy/ReadingOrder.php \
    src/Services/Media/MediaCaptionFormatter.php \
    src/Services/Search/FullTextSearchFactory.php \
    src/Twig/AppTwigExtension.php \
    templates/site/inscription/_carrier_geography_ru.html.twig \
    templates/site/inscription/show_russian.html.twig
do
    mkdir -p -- "$target/$(dirname "$file")"
    cp -- "$project/$file" "$target/$file"
done

mkdir -p -- "$target/tools/epidoc-stylesheets"
git -C "$stylesheets" archive --output="$target/.epidoc.tar" "$stylesheet_commit"
tar -xf "$target/.epidoc.tar" -C "$target/tools/epidoc-stylesheets"
rm -- "$target/.epidoc.tar"
