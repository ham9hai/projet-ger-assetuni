-- Add equipment matching available images without modifying or deleting existing items.
INSERT IGNORE INTO equipment (asset_code, name, category, description, lab_id, status, item_condition, created_at) VALUES
  ('3DP-001', '3D printer', 'Fabrication', 'Desktop FDM 3D printer for student prototypes and enclosures.', 1, 'ACTIVE', 'GOOD', UTC_TIMESTAMP()),
  ('LAP-001', 'Lab laptop', 'Computers', 'Portable workstation preconfigured for lab coursework and testing.', 2, 'ACTIVE', 'GOOD', UTC_TIMESTAMP()),
  ('MIC-001', 'Digital microscope', 'Measurement', 'Bench microscope for inspecting circuit boards and small components.', 1, 'ACTIVE', 'GOOD', UTC_TIMESTAMP()),
  ('MLT-001', 'Digital multimeter', 'Measurement', 'Handheld multimeter for voltage, current, and resistance measurements.', 1, 'ACTIVE', 'GOOD', UTC_TIMESTAMP()),
  ('SWT-001', 'Managed network switch', 'Networking', '24-port training switch for VLAN and switching lab exercises.', 2, 'ACTIVE', 'GOOD', UTC_TIMESTAMP()),
  ('PRJ-001', 'Portable projector', 'Audiovisual', 'Compact HDMI projector for lab presentations and project demos.', 2, 'ACTIVE', 'GOOD', UTC_TIMESTAMP());
