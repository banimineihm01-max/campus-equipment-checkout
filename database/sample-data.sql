USE campus_equipment_checkout;

INSERT INTO categories (name, description)
SELECT 'Laptops', 'Laptops available for campus checkout'
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE name = 'Laptops');

INSERT INTO equipment (category_id, asset_tag, name)
SELECT category_id, 'LAP-001', 'Dell Laptop'
FROM categories
WHERE name = 'Laptops'
  AND NOT EXISTS (SELECT 1 FROM equipment WHERE asset_tag = 'LAP-001');

INSERT IGNORE INTO categories (name) VALUES ('Projectors'), ('Cameras'), ('Tablets');

INSERT IGNORE INTO equipment (category_id, asset_tag, name)
SELECT category_id, 'PROJ-001', 'Epson Projector' FROM categories WHERE name = 'Projectors'
UNION ALL
SELECT category_id, 'CAM-001', 'Canon Camera' FROM categories WHERE name = 'Cameras'
UNION ALL
SELECT category_id, 'TAB-001', 'Samsung Galaxy Tab' FROM categories WHERE name = 'Tablets';
