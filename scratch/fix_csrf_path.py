import os
import re

actions_dir = "actions"

count = 0
for root, dirs, files in os.walk(actions_dir):
    for file in files:
        if file.endswith(".php"):
            filepath = os.path.join(root, file)
            with open(filepath, "r", encoding="utf-8", errors="ignore") as f:
                content = f.read()
            
            # Find the bad require_once
            if "require_once __DIR__ . '/../" in content and "/helpers/CSRF.php';" in content:
                # We need to remove the extra '/../'
                new_content = re.sub(r"__DIR__ \. '\/\.\.\/(\.\.\/)+helpers\/CSRF\.php'", lambda m: f"__DIR__ . '/{m.group(1)}helpers/CSRF.php'", content)
                if new_content != content:
                    with open(filepath, "w", encoding="utf-8") as f:
                        f.write(new_content)
                    print(f"Fixed {filepath}")
                    count += 1

print(f"Done, fixed {count} files")
