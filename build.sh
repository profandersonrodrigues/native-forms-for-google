#!/bin/sh
set -eu
cd "$(dirname "$0")"
slug=native-forms-for-google
version=$(sed -n 's/^ \* Version: //p' "$slug.php")
test -n "$version"
grep -Fxq "Stable tag: $version" readme.txt
mkdir -p dist
out="$PWD/dist/$slug-$version.zip"
stage=$(mktemp -d)
trap 'rm -rf "$stage"' EXIT
mkdir "$stage/$slug"
cp -R "$slug.php" includes assets uninstall.php readme.txt LICENSE "$stage/$slug/"
chmod -R u=rwX,go=rX "$stage/$slug"
(cd "$stage" && zip -q -r package.zip "$slug")
unzip -tq "$stage/package.zip"
mv "$stage/package.zip" "$out"
echo "$out"
