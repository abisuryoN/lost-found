import csv
import gzip
import json
import re
import subprocess
from collections import Counter, defaultdict
from pathlib import Path
from zipfile import ZipFile

from openpyxl import load_workbook
from PIL import Image

out=Path(__file__).resolve().parent.parent
scripts=out/"Test Scripts"
cases=json.loads((scripts/"cases.json").read_text())
results=json.loads((scripts/"results.json").read_text())
coverage=json.loads((scripts/"coverage-summary.json").read_text())
assert len(cases)==37
assert list(sorted(x for x in results if x.startswith("BB-")))==[f"BB-{i:02}" for i in range(1,38)]
assert list(sorted(x for x in results if x.startswith("WB-")))==[f"WB-{i:02}" for i in range(1,7)]
all_png = set()
for ident,res in results.items():
    assert res["status"] in {"PASS","FAIL","BLOCKED"}
    assert res["screenshots"], ident
    for path in res["screenshots"]:
        assert Path(path).name.startswith(ident)
        with Image.open(out/path) as image:
            assert image.format=="PNG" and image.width>=1440
            image.verify()
        all_png.add(out/path)
assert all_png==set(out.glob("Screenshots/*/*.png"))
bb=load_workbook(out/"Blackbox Testing.xlsx", data_only=False)
wb=load_workbook(out/"Whitebox Testing.xlsx", data_only=False)
bugs=load_workbook(out/"Bug Report.xlsx", data_only=False)
assert bb["Hasil Black-Box"].max_row==38
assert bugs["Daftar Temuan"].max_row==10
assert wb["Metrik CFG"].max_row==len(coverage["graphs"])+1
for row in bb["Hasil Black-Box"].iter_rows(min_row=2):
    assert row[6].value==results[row[0].value]["status"]
    assert row[7].hyperlink.target in results[row[0].value]["screenshots"]
for book in (bb,wb,bugs):
    for sheet in book:
        for row in sheet.iter_rows():
            for cell in row:
                if cell.hyperlink:
                    assert (out/cell.hyperlink.target).is_file(), cell.hyperlink.target

# Recount line markers, conditional outcomes and complete path hits from per-request traces.
raw_lines,raw_graphs=defaultdict(dict),defaultdict(lambda:defaultdict(set))
seen_paths=defaultdict(set)
total=0
with gzip.open(scripts/"xdebug-requests.jsonl.gz","rt") as stream:
    for record in stream:
        total+=1
        event=json.loads(record)
        assert event["test"] in results
        for file,entry in event["files"].items():
            items=entry["lines"].items() if isinstance(entry["lines"],dict) else enumerate(entry["lines"])
            for n,v in items:
                n=int(n)
                if n>0:
                    raw_lines[file][n]=max(v,raw_lines[file].get(n,-2))
            for fn,x in entry["functions"].items():
                items=x["branches"].items() if isinstance(x["branches"],dict) else enumerate(x["branches"])
                for source,block in items:
                    if len(set(block["out"])) > 1:
                        seen=raw_graphs[file,fn][int(source)]
                        for j,(target,hit) in enumerate(zip(block["out"],block["out_hit"])):
                            seen.add((target,None))
                            if hit:
                                seen.add((target,True))
                for node_sequence in x["paths"]:
                    if node_sequence["hit"]:
                        seen_paths[file,fn].add(tuple(node_sequence["path"]))
assert total==coverage["requests"]
for file,hit,total in coverage["lines"]:
    assert sum(n>0 for n in raw_lines[file].values())==hit
    assert sum(n!=-2 for n in raw_lines[file].values())==total
for graph in coverage["graphs"]:
    key=graph["file"],graph["function"]
    assert graph["vg"]==graph["edges"]-graph["nodes"]+2
    assert graph["basis"][1]==graph["basis"][2]==graph["vg"], key
    if not graph["manual"]:
        visited=raw_graphs[key]
        assert len(seen_paths[key])==graph["paths"][0], key
        hits=sum(sum(flag is True for _,flag in edges) for edges in visited.values())
        count=sum(sum(flag is None for _,flag in edges) for edges in visited.values())
        # Conditional exits can be inferred from matched complete end paths.
        a,b=graph["conditional"]
        assert hits<=a<=b<=count, (key,hits,a,b,count)
    for ext in (".dot",".pdf",".png",".svg"):
        assert (out/"Flowgraphs"/(graph["diagram"]+ext)).stat().st_size>100

doc=out/"Laporan Pengujian Lost and Found.docx"
with ZipFile(doc) as zip_:
    assert zip_.testzip() is None
    body=zip_.read("word/document.xml").decode()
    for name in ("Pendahuluan","Control Flow Graph","Independent Path","Kesimpulan","BB-37"):
        assert name in body
pdf=out/"Laporan Pengujian Lost and Found.pdf"
texts=subprocess.check_output(["pdftotext","-layout",str(pdf),"-"],text=True)
assert "Kesimpulan" in texts and all(f"BB-{i:02}" in texts for i in range(1,38))
hits=sum(row[1] for row in coverage["lines"])
total=sum(row[2] for row in coverage["lines"])
assert f"{hits}/{total}" in texts
meta=subprocess.check_output(["pdfinfo",str(pdf)],text=True)
assert re.search(r"Page size:\s+.*A4",meta)
status=Counter(r["status"] for k,r in results.items() if k.startswith("BB-"))
print("Black-box",dict(sorted(status.items())))
print("White-box",len(coverage["graphs"]),"CFG,",len(coverage["paths"]),"jalur basis.")
print("Bukti",len(all_png),"PNG.")
print("PDF",re.search(r"Pages:\s+(\d+)",meta)[1],"halaman.")
