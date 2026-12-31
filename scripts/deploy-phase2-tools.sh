#!/usr/bin/env bash
# Targeted Phase 2 release, from the existing buddytech-deploy Git checkout.
# Usage: bash deploy-phase2-tools.sh <verified commit> <public_html>
set -euo pipefail
commit=$(git rev-parse "${1:?Pass tested commit}^{commit}")
public=$(realpath "${2:?Pass public_html}")
base=8ec4071092d3efce583b43712d412a98db379184
[[ -d "$public/tools" && -d "$public/assets/online-tools" && -f "$public/sitemap.xml" ]] || { echo "Expected live site not found."; exit 1; }
stage=$(mktemp -d "$(dirname "$public")/.buddytech-phase2-stage.XXXXXX")
backup=$(mktemp -d "$(dirname "$public")/buddytech-phase2-backup.XXXXXX")
new_files=(
  assets/online-tools/phase2-core.js
  assets/online-tools/phase2-xml.js
  assets/online-tools/phase2-images.js
  assets/online-tools/phase2.js
  assets/online-tools/phase2.css
  tools/xml-formatter.html
  tools/xml-to-json-converter.html
  tools/aspect-ratio-calculator.html
  tools/image-metadata-remover.html
  tools/image-pixelator.html
  tools/bulk-image-resizer.html
  tools/hex-to-rgb.html
  tools/uuid-generator.html
  tools/json-to-typescript.html
  tools/file-size-converter.html
  tools/image-to-base64.html
  tools/keyword-counter.html
  tools/paragraph-counter.html
  tools/character-frequency-counter.html
  tools/japanese-character-counter.html
  tools/text-similarity-checker.html
  tools/shuffle-letters-generator.html
  tools/fake-words-generator.html
  tools/win-loss-tie-percentage-calculator.html
  tools/twitch-emote-resizer.html
)
existing=(tools/index.html tools/free-time-card-calculator.html tools/timesheet-calculator-with-lunch.html tools/decimal-timesheet-calculator.html)
all=("${new_files[@]}" "${existing[@]}" sitemap.xml)
started=0
cleanup(){
  rc=$?
  if [[ $rc != 0 && $started == 1 ]]; then
    echo "Deployment failed; restoring backups."
    for path in "${all[@]}"; do
      if [[ -f "$backup/$path" ]]; then cp -p "$backup/$path" "$public/$path" || true
      elif [[ -f "$public/$path" && -f "$stage/$path" ]] && cmp -s "$public/$path" "$stage/$path"; then rm -f "$public/$path"; fi
    done
  fi
  rm -rf "$stage"
  echo "Backup directory: $backup"
  return "$rc"
}
trap cleanup EXIT
git archive "$commit" "${all[@]}" | tar -x -C "$stage"
for path in "${all[@]}"; do [[ -f "$stage/$path" ]] || { echo "Missing staged file: $path"; exit 1; }; done
for path in "${new_files[@]}"; do
  if [[ -e "$public/$path" ]] && ! cmp -s "$stage/$path" "$public/$path"; then echo "Conflicting live file: $path"; exit 1; fi
done
# Refuse to overwrite edits not present in the known previous release.
for path in "${existing[@]}"; do
  [[ -f "$public/$path" ]] || { echo "Missing current file: $path"; exit 1; }
  if ! cmp -s "$stage/$path" "$public/$path"; then
    git show "$base:$path" > "$stage/previous"
    # Earlier deployment used an exact git show copy, but tolerate whitespace at EOF.
    php -r 'if(rtrim(file_get_contents($argv[1]))!==rtrim(file_get_contents($argv[2])))exit(1);' "$stage/previous" "$public/$path" || { echo "Live file differs from known original: $path"; exit 1; }
  fi
done
# Preserve every existing sitemap URL; append only the new tool URLs.
php -r '
  $live=file_get_contents($argv[1]);$source=file_get_contents($argv[2]);$extra="";
  if(substr_count($live,"</urlset>")!==1){fwrite(STDERR,"Unexpected live sitemap format.\n");exit(1);}
  foreach(array_slice($argv,4) as $path){if(!str_starts_with($path,"tools/"))continue;$tag="<loc>https://buddytechapps.com/".$path."</loc>";if(!str_contains($source,$tag))exit(1);if(!str_contains($live,$tag))$extra.="  <url>".$tag."</url>\n";}
  $xml=str_replace("</urlset>",$extra."</urlset>",$live);
  if(function_exists("simplexml_load_string")&&!simplexml_load_string($xml))exit(1);
  if(file_put_contents($argv[3],$xml)===false)exit(1);
' "$public/sitemap.xml" "$stage/sitemap.xml" "$stage/sitemap-merged.xml" "${new_files[@]}"
mv "$stage/sitemap-merged.xml" "$stage/sitemap.xml"
for path in "${all[@]}"; do
  if [[ -f "$public/$path" ]]; then mkdir -p "$backup/$(dirname "$path")"; cp -p "$public/$path" "$backup/$path"; fi
done
started=1
for path in "${all[@]}"; do
  tmp="$public/$path.phase2-tmp.$$"; cp "$stage/$path" "$tmp"; chmod 644 "$tmp"; mv -f "$tmp" "$public/$path"
done
started=0
echo "Phase 2 deployed: 20 new tools, 45 directory cards, 3 calculator promotions, sitemap preserved."
for path in "${new_files[@]}" tools/index.html sitemap.xml; do
  [[ "$path" == tools/* || "$path" == sitemap.xml ]] || continue
  printf '%-55s ' "$path"
  curl -sSL --max-time 15 -o /dev/null -w '%{http_code}\n' "https://buddytechapps.com/$path" || echo "Request failed."
done
