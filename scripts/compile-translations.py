"""Compile the bundled single-line PO catalogues (UTF-8) without external tools."""
import json, pathlib, re, struct
root=pathlib.Path(__file__).resolve().parents[1]/'yt-forms'/'languages'
for path in root.glob('*.po'):
    pairs={json.loads(k):json.loads(v) for k,v in re.findall(r'^msgid (".*")\nmsgstr (".*")$',path.read_text(),re.M)}
    if '' not in pairs or len(pairs)<2 or any(not v for v in pairs.values()):
        raise ValueError(f'Incomplete or unsupported PO file: {path}')
    keys=sorted(pairs)
    ids=[k.encode() for k in keys]; vals=[pairs[k].encode() for k in keys]
    count=len(keys); start=28+16*count
    orig=b'\0'.join(ids)+b'\0'; trans=b'\0'.join(vals)+b'\0'
    def table(strings,offset):
        out=b''
        for v in strings:
            out+=struct.pack('<2I',len(v),offset);offset+=len(v)+1
        return out
    path.with_suffix('.mo').write_bytes(struct.pack('<7I',0x950412de,0,count,28,28+8*count,0,0)+table(ids,start)+table(vals,start+len(orig))+orig+trans)
