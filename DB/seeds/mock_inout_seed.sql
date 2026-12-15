-- Sample locations and gate entries for manual testing
USE `inout`;

INSERT IGNORE INTO `loc` (`id`, `loc`) VALUES
  (1, 'Main Library'),
  (2, 'Reading Room'),
  (3, 'Digital Zone');

UPDATE `setup` SET `value` = 'Central Campus Library' WHERE `var` = 'cname';

INSERT IGNORE INTO `news` (`id`, `edate`, `nhead`, `nbody`, `nfoot`, `status`, `loc`) VALUES
  (1, CURDATE(), 'Welcome to Central Library', 'Please maintain silence inside the Reading Room. Extended hours until 9:00 PM during exam week.', 'Library Administration', 'Yes', 'ALL');

INSERT IGNORE INTO `inout`
  (`sl`, `cardnumber`, `name`, `gender`, `date`, `entry`, `exit`, `status`, `loc`, `cc`, `branch`, `sort1`, `sort2`, `email`, `mob`)
VALUES
  (1, 'USN001', 'Mr Aarav Sharma',   'M', CURDATE(), '09:10:00', '11:25:00', 'OUT', 'Main Library', 'Undergraduate Student', 'Main Campus Library', 'CS',  'Sem 4', 'aarav.sharma@example.edu',  '9876543210'),
  (2, 'USN002', 'Ms Priya Nair',     'F', CURDATE(), '09:35:00', '20:30:00', 'IN',  'Main Library', 'Undergraduate Student', 'Main Campus Library', 'EC',  'Sem 6', 'priya.nair@example.edu',    '9876543211'),
  (3, 'USN003', 'Mr Liam O''Brien',  'M', CURDATE(), '10:05:00', '12:40:00', 'OUT', 'Reading Room', 'Postgraduate Student',  'Engineering Block',   'ME',  'Sem 2', 'liam.obrien@example.edu',   '9876543212'),
  (4, 'USN004', 'Dr Meera Iyer',     'F', CURDATE(), '10:30:00', '20:30:00', 'IN',  'Reading Room', 'Faculty',               'Science Reading Room','PHY', 'Staff', 'meera.iyer@example.edu',    '9876543213'),
  (5, 'USN005', 'Ms Ananya Verma',   'F', CURDATE(), '11:15:00', '20:30:00', 'IN',  'Main Library', 'Research Scholar',      'Main Campus Library', 'BIO', 'PhD',   'ananya.verma@example.edu',  '9876543214'),
  (6, 'USN008', 'Mr Vikram Desai',   'M', CURDATE(), '12:00:00', '14:15:00', 'OUT', 'Digital Zone', 'Undergraduate Student', 'Main Campus Library', 'CE',  'Sem 8', 'vikram.desai@example.edu',  '9876543217'),
  (7, 'USN009', 'Ms Neha Kulkarni',  'F', CURDATE(), '13:20:00', '20:30:00', 'IN',  'Digital Zone', 'Undergraduate Student', 'Main Campus Library', 'CS',  'Sem 4', 'neha.kulkarni@example.edu', '9876543218'),
  (8, 'USN001', 'Mr Aarav Sharma',   'M', DATE_SUB(CURDATE(), INTERVAL 1 DAY), '09:00:00', '13:30:00', 'OUT', 'Main Library', 'Undergraduate Student', 'Main Campus Library', 'CS', 'Sem 4', 'aarav.sharma@example.edu', '9876543210'),
  (9, 'USN002', 'Ms Priya Nair',     'F', DATE_SUB(CURDATE(), INTERVAL 1 DAY), '14:00:00', '18:00:00', 'OUT', 'Reading Room', 'Undergraduate Student', 'Main Campus Library', 'EC', 'Sem 6', 'priya.nair@example.edu',   '9876543211'),
  (10,'USN010', 'Mr Arjun Reddy',    'M', DATE_SUB(CURDATE(), INTERVAL 2 DAY), '10:00:00', '16:15:00', 'OUT', 'Main Library', 'Faculty',               'Engineering Block',   'EE', 'Staff', 'arjun.reddy@example.edu',  '9876543219');
