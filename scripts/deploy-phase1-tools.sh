#!/usr/bin/env bash
# Targeted Hostinger release. Run from the existing buddytech-deploy Git checkout.
# Usage: bash deploy-phase1-tools.sh <verified-commit> <public_html-directory>
set -euo pipefail
commit=$(git rev-parse "${1:?Pass tested commit}^{commit}")
public=$(realpath "${2:?Pass the public_html path}")
[[ -d "$public/tools" && -d "$public/assets/online-tools" && -f "$public/sitemap.xml" && -f "$public/tools/index.html" ]] || { echo "Expected current BuddyTech site was not found."; exit 1; }
stage=$(mktemp -d "$(dirname "$public")/.buddytech-phase1-stage.XXXXXX")
backup=$(mktemp -d "$(dirname "$public")/buddytech-phase1-backup.XXXXXX")
committed=0
new_files=(
  assets/online-tools/phase1-core.js
  assets/online-tools/phase1-icons.js
  assets/online-tools/phase1-regex-worker.js
  assets/online-tools/phase1.js
  assets/online-tools/phase1.css
  tools/text-reverser.html
  tools/case-converter.html
  tools/remove-duplicate-lines.html
  tools/remove-line-breaks.html
  tools/alphabetical-order-sorter.html
  tools/find-and-replace-text.html
  tools/px-to-rem-converter.html
  tools/random-pin-generator.html
  tools/csv-to-qif-converter.html
  tools/vcf-to-csv-converter.html
  tools/base32-encoder.html
  tools/mime-encoder.html
  tools/ascii-encoder.html
  tools/colour-shade-generator.html
  tools/css-text-gradient-generator.html
  tools/text-difference-checker.html
  tools/android-app-icon-generator.html
  tools/cron-expression-generator.html
  tools/diceware-passphrase-generator.html
  tools/csv-to-json.html
)
cleanup() {
  local rc=$?
  if [[ $rc != 0 && $committed == 1 ]]; then
    echo "Release failed: restoring previous tools directory index and sitemap."
    cp -p "$backup/tools/index.html" "$public/tools/index.html" || true
    cp -p "$backup/sitemap.xml" "$public/sitemap.xml" || true
    for path in "${new_files[@]}"; do
      if [[ -f "$backup/$path" ]]; then cp -p "$backup/$path" "$public/$path" || true
      elif [[ -f "$stage/$path" ]] && cmp -s "$stage/$path" "$public/$path"; then rm -f "$public/$path"; fi
    done
  fi
  rm -rf "$stage"
  echo "Backup directory: $backup"
  return "$rc"
}
trap cleanup EXIT
git archive "$commit" "${new_files[@]}" tools/index.html sitemap.xml | tar -x -C "$stage"
# Fail closed rather than overwriting any unrelated live edits or conflicting tool URLs.
php -r '
  $old=file_get_contents($argv[1]);$new=file_get_contents($argv[2]);
  preg_match_all("~<a\s+class=[\"\x27]tool-card[\"\x27]\s+href=[\"\x27]([^\"\x27]+)~i",$old,$m);
  if(count($m[1])<6){fwrite(STDERR,"Live tool index format differs; manual review required.\n");exit(1);}
  foreach($m[1] as $href){if(strpos($new,"href=\"".$href."\"")===false){fwrite(STDERR,"Live tool link is missing from new index: ".$href."\n");exit(1);}}
' "$public/tools/index.html" "$stage/tools/index.html"
for path in "${new_files[@]}"; do
  [[ -f "$stage/$path" ]] || { echo "Missing staged file: $path"; exit 1; }
  if [[ -e "$public/$path" ]] && ! cmp -s "$stage/$path" "$public/$path"; then echo "Conflicting live file: $path; aborting."; exit 1; fi
done
# Preserve live sitemap URLs and append only the staged Phase 1 URLs.
php -r '
  $live=file_get_contents($argv[1]);$source=file_get_contents($argv[2]);$extra="";
  if(substr_count($live,"</urlset>")!==1){fwrite(STDERR,"Unexpected live sitemap structure.\n");exit(1);}
  foreach(array_slice($argv,4) as $path){if(!str_starts_with($path,"tools/"))continue;$url="https://buddytechapps.com/".$path;$tag="<loc>".$url."</loc>";if(!str_contains($source,$tag)){fwrite(STDERR,"Missing source sitemap URL: ".$url."\n");exit(1);}if(!str_contains($live,$tag))$extra.="  <url>".$tag."</url>\n";}
  $xml=str_replace("</urlset>",$extra."</urlset>",$live);
  if(function_exists("simplexml_load_string")&&!simplexml_load_string($xml)){fwrite(STDERR,"Invalid merged sitemap.\n");exit(1);}
  if(file_put_contents($argv[3],$xml)===false)exit(1);
' "$public/sitemap.xml" "$stage/sitemap.xml" "$stage/sitemap-merged.xml" "${new_files[@]}"
mkdir -p "$backup/tools"
cp -p "$public/tools/index.html" "$backup/tools/index.html"
cp -p "$public/sitemap.xml" "$backup/sitemap.xml"
for path in "${new_files[@]}"; do
  if [[ -f "$public/$path" ]]; then mkdir -p "$backup/$(dirname "$path")"; cp -p "$public/$path" "$backup/$path"; fi
done
committed=1
# Copy assets/pages first; only then publish the discoverable index and sitemap.
for path in "${new_files[@]}"; do
  temp="$public/$path.phase1-tmp.$$"; cp "$stage/$path" "$temp"; chmod 644 "$temp"; mv -f "$temp" "$public/$path"
done
temp="$public/tools/index.html.phase1-tmp.$$"; cp "$stage/tools/index.html" "$temp"; chmod 644 "$temp"; mv -f "$temp" "$public/tools/index.html"
temp="$public/sitemap.xml.phase1-tmp.$$"; cp "$stage/sitemap-merged.xml" "$temp"; chmod 644 "$temp"; mv -f "$temp" "$public/sitemap.xml"
committed=0
echo "Phase 1 release copied: 20 pages, 5 new assets, tools index, preserved sitemap."
echo "Checking live site (a 200 alone does not guarantee indexing):"
for path in "${new_files[@]}"; do
  [[ "$path" == tools/* ]] || continue
  printf '%-55s ' "$path"
  curl -sS -L --max-time 15 -o /dev/null -w '%{http_code}\n' "https://buddytechapps.com/$path" || echo "request failed"
done
printf 'tools/index.html: '; curl -sSL --max-time 15 -o /dev/null -w '%{http_code}\n' https://buddytechapps.com/tools/index.html || true
printf 'sitemap.xml: '; curl -sSL --max-time 15 -o /dev/null -w '%{http_code}\n' https://buddytechapps.com/sitemap.xml || true
