#!/usr/bin/env python3
"""Apply only colour changes to the existing BuddyTech theme. Never mirror the fallback tree over Hostinger."""
import argparse
import datetime
import os
from pathlib import Path
import re
import shutil
import tempfile


FILES = (
    'assets/studio.css', 'assets/services.css', 'assets/guides.css',
    'assets/analytics-consent.css', 'assets/pdf-tools/tools.css',
    'assets/online-tools/tools.css', 'assets/favicon.svg',
)
# Distinct light/dark variants preserve contrast instead of putting mint
# text on white, or white lettering on mint buttons.
DARK = {
    '#a6a9ff':'#4fd1b5', '#afadff':'#4fd1b5', '#c7c7ff':'#a7e9db',
    '#c4c6ff':'#a7e9db', '#c9c2f5':'#a7e9db', '#d5d9ff':'#c4e9e2',
    '#6055e8':'#0f766e', '#7166f6':'#115e59', '#9b91ff':'#0f766e',
    '#574be0':'#115e59', '#6758e64d':'#0f766e33', '#33296a70':'#0f766e22',
    '#423d8b77':'#0f766e22', '#51448e55':'#0f766e22', '#3d3379aa':'#0f766e33',
    '#6561ab':'#378d83', '#b4b9ff0a':'#4fd1b50a', '#cad0ff44':'#4fd1b544',
    '#23558d':'#0f766e', '#193b60':'#115e59', '#194575':'#115e59',
}
LIGHT = dict(DARK, **{
    '#a6a9ff':'#0f766e', '#afadff':'#0f766e', '#c7c7ff':'#0f766e',
    '#c4c6ff':'#0f766e', '#c9c2f5':'#115e59', '#d5d9ff':'#115e59',
    '#e8f1fb':'#e0f5ef', '#e5edf7':'#d5efe8',
    '#cad0ff44':'#0f766e44', '#b4b9ff0a':'#0f766e0a',
})
FAVICON = {'#a49aff':'#0f766e','#7466fa':'#137f73','#463ac4':'#115e59'}
MARKER = '/* BuddyTech teal brand tokens */'


def recolor(text, mapping):
    return re.sub(r'#[0-9a-fA-F]{3,8}(?![0-9a-fA-F])',
                  lambda m: mapping.get(m.group().lower(), m.group()), text)


def patch_file(path, text, light):
    if path == 'assets/favicon.svg':
        return recolor(text, FAVICON).replace('fill="url(#mark)"/>','fill="url(#mark)" stroke="#4fd1b5" stroke-width="12"/>',1)
    # Stand-alone online tools are always white; analytics dialog has its own dark surface.
    palette = LIGHT if (light or path == 'assets/online-tools/tools.css') else DARK
    if path == 'assets/analytics-consent.css':
        palette = DARK
    if path == 'assets/studio.css':
        # Do not overwrite the live theme's background, layout or other root tokens.
        # Recognise existing theme CSS and fail closed on unexpected files.
        if not all(token in text for token in (':root','--accent','--indigo','.logo','.brand','.btn')):
            raise ValueError('studio.css no longer has the expected BuddyTech theme; inspect manually.')
        if MARKER in text:
            return text
        text = recolor(text,palette)
        accent = '#0f766e' if light else '#4fd1b5'
        text = re.sub(r'(--accent\s*:\s*)#[0-9a-fA-F]{3,8}\b',lambda m:m[1]+accent,text)
        text = re.sub(r'(--indigo\s*:\s*)#[0-9a-fA-F]{3,8}\b',lambda m:m[1]+'#0f766e',text)
        text += '\n'+MARKER+'\n'+f'''\
:root{{--brand-accent:#4fd1b5;--accent:{accent};--indigo:#0f766e}}
.logo{{background:linear-gradient(140deg,#0f766e,#115e59);color:#fff;box-shadow:inset 0 0 0 1px #4fd1b5,0 4px 22px #0f766e33}}
.brand strong,.kicker,.hero .kicker,.product-hero .kicker,.detail-link{{color:var(--accent)}}
.btn:where(:not(.secondary):not(.play):not(:disabled)){{background:var(--indigo);color:#fff}}
.btn:where(:not(.secondary):not(.play):not(:disabled)):hover{{background:#115e59;color:#fff}}
a:focus-visible{{outline-color:#0f766e}}
'''
        return text
    return recolor(text, palette)


def prepare(root):
    studio_path=root/FILES[0]
    if studio_path.is_symlink() or not studio_path.is_file() or root not in studio_path.resolve().parents:
        raise ValueError('Missing or unsafe required asset: assets/studio.css')
    studio=studio_path.read_text(encoding='utf-8')
    light=bool(re.search(r'color-scheme\s*:\s*light|--bg\s*:\s*#(?:fff|ffffff)\b',studio,re.I))
    changes={}
    for name in FILES:
        path=root/name
        if path.is_symlink() or root not in path.resolve().parents:
            raise ValueError(f'Unsafe asset: {name}')
        if not path.exists():
            print('Optional asset not present; skipped:',name)
            continue
        if not path.is_file():
            raise ValueError(f'Not a regular asset file: {name}')
        original=path.read_text(encoding='utf-8')
        patched=patch_file(name,original,light)
        if original!=patched:
            changes[name]=patched
    return changes


def apply(root,changes,backup):
    backup.mkdir(parents=True,exist_ok=False)
    for name in changes:
        dest=backup/name
        dest.parent.mkdir(parents=True,exist_ok=True)
        shutil.copy2(root/name,dest)
    written=[]
    try:
        for name,content in changes.items():
            path=root/name
            fd,temp=tempfile.mkstemp(dir=path.parent,prefix='.teal-')
            try:
                with os.fdopen(fd,'w',encoding='utf-8') as out:
                    out.write(content)
                shutil.copymode(path,temp)
                os.replace(temp,path)
                written.append(name)
            finally:
                if os.path.exists(temp): os.unlink(temp)
    except Exception:
        for name in written:
            shutil.copy2(backup/name,root/name)
        raise


def main():
    parser=argparse.ArgumentParser(description=__doc__)
    parser.add_argument('root',type=Path)
    parser.add_argument('--apply',action='store_true')
    args=parser.parse_args()
    root=args.root.resolve(strict=True)
    changes=prepare(root)
    for name in changes: print('Change:',name)
    if not changes:
        print('Already current; no changes.'); return
    if not args.apply:
        print('Dry run only; no files changed.'); return
    backup=root.parent/('buddytech-teal-backup-'+datetime.datetime.now(datetime.timezone.utc).strftime('%Y%m%d-%H%M%S-%f'))
    apply(root,changes,backup)
    print('Updated',len(changes),'assets. Backup:',backup)


if __name__=='__main__': main()
