SET NAMES utf8mb4;
INSERT IGNORE INTO funding_sources(id,name) VALUES (1,'เงินอุดหนุน'),(2,'เงินรายได้สถานศึกษา'),(3,'เงินอื่น ๆ');
INSERT IGNORE INTO budget_categories(id,name,icon,sort_order) VALUES (1,'งบบุคลากร','bi-people',1),(2,'งบดำเนินงาน','bi-gear',2),(3,'งบลงทุน','bi-building',3),(4,'งบเงินอุดหนุน','bi-bank',4),(5,'งบรายจ่ายอื่น','bi-wallet2',5);
INSERT IGNORE INTO budget_periods(id,name,order_num) VALUES (1,'ไตรมาส 1',1),(2,'ไตรมาส 2',2),(3,'ไตรมาส 3',3),(4,'ไตรมาส 4',4);
-- ปีงบประมาณไทยเริ่มเดือนตุลาคม
INSERT INTO fiscal_years(year_name,is_active) SELECT YEAR(CURDATE()) + 543 + IF(MONTH(CURDATE()) >= 10,1,0),1 WHERE NOT EXISTS (SELECT 1 FROM fiscal_years);
INSERT IGNORE INTO system_settings(setting_key,setting_value) VALUES ('system_name','MVC BUDGET PRO'),('primary_color','#3b82f6'),('allow_borrow','1');
INSERT IGNORE INTO system_settings(setting_key,setting_value) SELECT 'current_fiscal_year',CAST(year_name AS CHAR) FROM fiscal_years WHERE is_active=1;
INSERT IGNORE INTO budget_categories(id,name,icon,sort_order,budget_scope) VALUES (6,'งบบุคลากร','bi-people',1,'estimated'),(7,'งบดำเนินงาน','bi-gear',2,'estimated'),(8,'งบลงทุน','bi-building',3,'estimated'),(9,'งบเงินอุดหนุน','bi-bank',4,'estimated'),(10,'งบรายจ่ายอื่น','bi-wallet2',5,'estimated');
INSERT IGNORE INTO schema_migrations(version,details) VALUES ('budget_scopes_v1','Fresh install: independent estimated and actual workspaces');

INSERT IGNORE INTO budget_categories(id,name,icon,sort_order,budget_scope) VALUES (11,'งบบุคลากร','bi-people',1,'income'),(12,'งบดำเนินงาน','bi-gear',2,'income'),(13,'งบลงทุน','bi-building',3,'income'),(14,'งบเงินอุดหนุน','bi-bank',4,'income'),(15,'งบรายจ่ายอื่น','bi-wallet2',5,'income');
INSERT IGNORE INTO schema_migrations(version,details) VALUES ('workflows_v2','Fresh install: independent income and operation tracking');
