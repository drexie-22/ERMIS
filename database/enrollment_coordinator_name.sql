-- Existing Enrollment Coordinator account, verified in sis_db. No credential/role changes.
UPDATE users SET firstname='Honey Girl',middlename='C.',lastname='Bactad'
WHERE id=8 AND type=2 AND firstname IN ('HoneyGirl','Honey Girl') AND lastname='Bactad';
