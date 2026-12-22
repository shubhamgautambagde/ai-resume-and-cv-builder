-- Bootstrap seed: roles, permissions, role_permissions, plans, core settings.
-- Safe to re-run: uses INSERT ... ON DUPLICATE KEY UPDATE / INSERT IGNORE.

INSERT INTO roles (id, name, label) VALUES
 (1, 'admin', 'Administrator'),
 (2, 'user', 'Member')
ON DUPLICATE KEY UPDATE label = VALUES(label);

INSERT INTO permissions (id, `key`, label, category) VALUES
 (1, 'dashboard.view',       'View own dashboard',       'app'),
 (2, 'admin.view',           'View admin overview',      'admin'),
 (3, 'admin.users.view',     'View user accounts',        'admin'),
 (4, 'admin.users.manage',   'Suspend / change roles',    'admin'),
 (5, 'admin.audit.view',     'View audit log',            'admin'),
 (6, 'admin.settings.view',  'View settings',             'admin'),
 (7, 'admin.settings.manage','Change settings and plans', 'admin')
ON DUPLICATE KEY UPDATE label = VALUES(label);

INSERT IGNORE INTO role_permissions (role_id, permission_id) VALUES
 (2, 1),
 (1, 1), (1, 2), (1, 3), (1, 4), (1, 5), (1, 6), (1, 7);

INSERT INTO plans (id, `key`, name, price_monthly, currency, limits_json, features_json, active) VALUES
 (1, 'free', 'Free', 0.00, 'INR',
  '{"max_resumes":3,"suggestions_per_month":15,"layouts":["one_column"],"cover_letters":false,"max_share_links":1,"versions_kept":10}',
  '["ATS one-column template","Local wording suggestions","Browser print / PDF","1 share link"]',
  1),
 (2, 'pro', 'Pro', 999.00, 'INR',
  '{"max_resumes":100000,"suggestions_per_month":500,"layouts":["one_column","classic","modern"],"cover_letters":true,"max_share_links":10,"versions_kept":1000}',
  '["All premium layouts","Cover letter generator","Unlimited resumes","10 share links","Priority support"]',
  1)
ON DUPLICATE KEY UPDATE
 name = VALUES(name), price_monthly = VALUES(price_monthly),
 limits_json = VALUES(limits_json), features_json = VALUES(features_json), active = VALUES(active);

INSERT INTO settings (`key`, value_json) VALUES
 ('app.name',            '"ResumeForge"'),
 ('app.tagline',         '"Build an ATS-friendly resume in minutes"'),
 ('app.brand_color',     '"#1d4ed8"'),
 ('ai.provider',         '"local"'),
 ('ai.configured',        '0'),
 ('ai.connected_label',   '"Local suggestion engine (no external key)"'),
 ('share.default_ttl_days','30'),
 ('maintenance.enabled',  '0'),
 ('contact.email',       '"support@example.com"'),
 ('billing.gateway',      '"none"')
ON DUPLICATE KEY UPDATE value_json = VALUES(value_json);
