import os
import re

views_dirs = ["views", "auth"]
# Match <form ... method="POST" ...> (case insensitive for method)
pattern = re.compile(r"(<form[^>]*method\s*=\s*['\"]POST['\"][^>]*>)", re.IGNORECASE)

count = 0
for view_dir in views_dirs:
    for root, dirs, files in os.walk(view_dir):
        for file in files:
            if file.endswith(".php"):
                filepath = os.path.join(root, file)
                with open(filepath, "r", encoding="utf-8", errors="ignore") as f:
                    content = f.read()
                
                if "CSRF::generateTokenField()" in content:
                    print(f"Skipping {filepath} (already has token)")
                    continue
                    
                rel_path = os.path.relpath(filepath, ".")
                depth = rel_path.count(os.sep) - 1
                prefix = "../" * (depth + 1)
                
                # We need to construct the path to helpers/CSRF.php based on the depth from the file to project root.
                # rel_path is e.g. views/admin/settings.php. Depth from project root is 2. (views -> admin)
                # To get to helpers from views/admin, we need ../../helpers/CSRF.php
                depth = max(1, rel_path.count(os.sep))
                prefix = "../" * depth
                csrf_code = f"\n    <?php require_once __DIR__ . '/{prefix}helpers/CSRF.php'; echo CSRF::generateTokenField(); ?>\n"
                
                new_content = pattern.sub(lambda m: m.group(1) + csrf_code, content)
                
                if new_content != content:
                    with open(filepath, "w", encoding="utf-8") as f:
                        f.write(new_content)
                    print(f"Updated {filepath}")
                    count += 1

print(f"Done, updated {count} files")
