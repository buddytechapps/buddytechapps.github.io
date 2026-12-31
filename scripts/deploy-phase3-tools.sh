#!/usr/bin/env bash
# Targeted Phase 3 release. Run from the existing buddytech-deploy checkout.
set -euo pipefail
commit=$(git rev-parse "${1:?Pass tested commit}^{commit}")
public=$(realpath "${2:?Pass public_html}")
base=754872f7e655c5441df2b4ce5a2b881b5186b306
[[ -d "$public/tools" && -d "$public/assets/online-tools" && -f "$public/sitemap.xml" && -f "$public/assets/online-tools/phase2-images.js" && -f "$public/assets/online-tools/phase1-icons.js" ]] || { echo "Expected live Phase 2 site not found."; exit 1; }
stage=$(mktemp -d "$(dirname "$public")/.buddytech-phase3-stage.XXXXXX")
backup=$(mktemp -d "$(dirname "$public")/buddytech-phase3-backup.XXXXXX")
new_files=(
  assets/online-tools/phase3-core.js
  assets/online-tools/phase3-codecs.js
  assets/online-tools/phase3-images.js
  assets/online-tools/phase3-worker.js
  assets/online-tools/phase3.js
  assets/online-tools/phase3.css
  assets/online-tools/vendor/bwip-js.min.js
  assets/online-tools/vendor/bwip-js.LICENSE.txt
  assets/online-tools/vendor/jsQR.js
  assets/online-tools/vendor/jsQR.LICENSE.txt
  assets/online-tools/vendor/README.txt
  tools/image-colour-picker.html
  tools/colour-palette-generator.html
  tools/js-regex-tester.html
  tools/crop-image-to-shape.html
  tools/wifi-qr-code-generator.html
  tools/vcard-qr-code-generator.html
  tools/bulk-qr-code-generator.html
  tools/micro-qr-code-generator.html
  tools/qr-code-checker.html
  tools/itf-14-barcode-generator.html
  tools/pdf417-barcode-generator.html
  tools/aztec-barcode-generator.html
  tools/datamatrix-barcode-generator.html
  tools/isbn-barcode-generator.html
)
all=("${new_files[@]}" tools/index.html sitemap.xml)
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
if ! cmp -s "$stage/tools/index.html" "$public/tools/index.html"; then
  git show "$base:tools/index.html" > "$stage/previous"
  php -r 'if(rtrim(file_get_contents($argv[1]))!==rtrim(file_get_contents($argv[2])))exit(1);' "$stage/previous" "$public/tools/index.html" || { echo "Live index differs from known Phase 2 version."; exit 1; }
fi
# Verify unmodified upstream vendor file blobs before publishing.
[[ $(git hash-object "$stage/assets/online-tools/vendor/bwip-js.min.js") == ad609952e410edd6aef9fb44d9474ae15b29dfb5 ]] || { echo "bwip-js integrity check failed."; exit 1; }
[[ $(git hash-object "$stage/assets/online-tools/vendor/jsQR.js") == 99ea9df26907009e5553233ffe03c529c1521739 ]] || { echo "jsQR integrity check failed."; exit 1; }
# Preserve all live sitemap URLs and append only the new tool URLs.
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
mkdir -p "$public/assets/online-tools/vendor"
started=1
for path in "${all[@]}"; do
  tmp="$public/$path.phase3-tmp.$$"; cp "$stage/$path" "$tmp"; chmod 644 "$tmp"; mv -f "$tmp" "$public/$path"
done
started=0
echo "Phase 3 deployed: 14 new tools, 59 directory cards, separate PDF Tools, sitemap preserved."
for path in "${new_files[@]}" tools/index.html sitemap.xml; do
  [[ "$path" == tools/* || "$path" == sitemap.xml || "$path" == assets/online-tools/vendor/*.js ]] || continue
  printf '%-55s ' "$path"
  curl -sSL --max-time 15 -o /dev/null -w '%{http_code}\n' "https://buddytechapps.com/$path" || echo "Request failed."
done
