"""Add explicit local Obsidian links after graphify update; no semantic AI calls.

Run from the isolated checkout after `graphify update . --no-cluster`.
Only project Markdown documentation is considered; environment/runtime data is excluded.
"""

from pathlib import Path
import hashlib
import json
import re

root = Path.cwd()
graph_path = root / "graphify-out/graph.json"
graph = json.loads(graph_path.read_text(encoding="utf-8"))
graph["nodes"] = [n for n in graph["nodes"] if n.get("_origin") != "obsidian-explicit"]
graph["links"] = [e for e in graph["links"] if e.get("_origin") != "obsidian-explicit"]
documents = sorted((root / "docs").rglob("*.md"))
by_title = {}
for document in documents:
    if ".obsidian" not in document.parts:
        by_title.setdefault(document.stem, []).append(document)


def node_id(document):
    return "doc:" + document.relative_to(root).as_posix()


unresolved = []
for document in documents:
    if ".obsidian" in document.parts:
        continue
    relative = document.relative_to(root).as_posix()
    graph["nodes"].append({"id": node_id(document), "label": document.stem,
                           "file_type": "document", "source_file": relative,
                           "source_location": "L1", "_origin": "obsidian-explicit"})
    for number, line in enumerate(document.read_text(encoding="utf-8-sig").splitlines(), 1):
        for link in re.findall(r"\[\[([^\]]+)\]\]", line):
            target = link.split("|", 1)[0].split("#", 1)[0]
            choices = by_title.get(Path(target).stem, [])
            if len(choices) != 1:
                unresolved.append({"source": relative, "target": target})
                continue
            graph["links"].append({"source": node_id(document), "target": node_id(choices[0]),
                                   "relation": "references", "confidence": "EXTRACTED",
                                   "source_file": relative, "source_location": f"L{number}",
                                   "weight": 1.0, "_origin": "obsidian-explicit"})

graph_path.write_text(json.dumps(graph, ensure_ascii=False), encoding="utf-8")
result = {"mode": "local AST plus explicit Obsidian links; no external AI",
          "nodes": len(graph["nodes"]), "links": len(graph["links"]),
          "document_nodes": sum(n.get("_origin") == "obsidian-explicit" for n in graph["nodes"]),
          "explicit_document_links": sum(e.get("_origin") == "obsidian-explicit" for e in graph["links"]),
          "unresolved_or_ambiguous_links": len(unresolved),
          "graph_sha256": hashlib.sha256(graph_path.read_bytes()).hexdigest()}
(root / "graphify-out/phase-832-doc-links.json").write_text(json.dumps(result, indent=2), encoding="utf-8")
print(json.dumps(result))
