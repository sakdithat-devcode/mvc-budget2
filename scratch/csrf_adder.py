import os
import re

actions_dir = "actions"
pattern = re.compile(r"if\s*\(\s*\$_SERVER\['REQUEST_METHOD'\]\s*===?\s*'POST'.*?\)\s*\{")

count = 0
for root, dirs, files in os.walk(actions_dir):
    for file in files:
        if file.endswith(".php"):
            filepath = os.path.join(root, file)
            with open(filepath, "r", encoding="utf-8", errors="ignore") as f:
                content = f.read()
            
            if "CSRF::validateToken()" in content:
                print(f"Skipping {filepath} (already has CSRF)")
                continue
                
            rel_path = os.path.relpath(filepath, actions_dir)
            depth = rel_path.count(os.sep)
            prefix = "../" * (depth + 1)
            csrf_code = f"\n    require_once __DIR__ . '/../{prefix}helpers/CSRF.php';\n    CSRF::validateToken();\n"
            
            match = pattern.search(content)
            if match:
                new_content = content[:match.end()] + csrf_code + content[match.end():]
                with open(filepath, "w", encoding="utf-8") as f:
                    f.write(new_content)
                print(f"Updated {filepath}")
                count += 1
            else:
                if "REQUEST_METHOD" in content:
                    print(f"FAILED TO MATCH: {filepath}")

print(f"Done, updated {count} files")
