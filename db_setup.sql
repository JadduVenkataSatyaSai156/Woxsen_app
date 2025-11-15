-- This is the db_setup.sql file

-- Table for Users
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` varchar(50) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Table for all your surveyed locations
CREATE TABLE `locations` (
  `name` varchar(100) NOT NULL,
  `lat` double NOT NULL,
  `lng` double NOT NULL,
  `floor` varchar(50) NOT NULL DEFAULT 'ground',
  PRIMARY KEY (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Insert your C-Wing survey data here
INSERT INTO `locations` (`name`, `lat`, `lng`, `floor`) VALUES
('C-012', 17.6466743, 77.800577, 'ground'),
('C-013', 17.6466967, 77.800547, 'ground'),
('C-014', 17.6466917, 77.8004592, 'ground'),
('C-015', 17.6467291, 77.800363, 'ground'),
('C-016', 17.6466718, 77.8002908, 'ground'),
('C-017', 17.6467197, 77.8002175, 'ground'),
('C-005', 17.6466825, 77.8003244, 'ground'),
('C-006 near wheelchair accessibility', 17.646676, 77.8002965, 'ground'),
('C-006 opposite staircase', 17.646607, 77.8003647, 'ground'),
('C-007 beside staircase', 17.6465956, 77.8005336, 'ground'),
('C-007 beside wheelchair accessibility', 17.6465883, 77.8005337, 'ground'),
('Restroom ground floor', 17.6467037, 77.8005612, 'ground'),
('Staircase beside restroom ground floor', 17.6466795, 77.800572, 'ground'),
('Staircase opposite to C-007', 17.6467193, 77.8003752, 'ground'),
('C-001', 17.6463807, 77.8001933, 'ground'),
('C-002 near wheelchair accessibility', 17.6463415, 77.8002789, 'ground'),
('C-002 near staircase', 17.6461613, 77.8003568, 'ground'),
('Staircase beside C-003', 17.6463049, 77.8003698, 'ground'),
('C-003 near wheelchair accessibility', 17.6464447, 77.8004943, 'ground'),
('C-003 near C-004', 17.6463729, 77.8005062, 'ground'),
('C-004 near C-003', 17.6463931, 77.80055021, 'ground'),
('C-004 near deadend', 17.6464555, 77.8006379, 'ground'),
('C-111', 17.6466026, 77.8005709, 'first'),
('C-112', 17.6466626, 77.800532, 'first'),
('C-113', 17.646627, 77.8004817, 'first'),
('C-114', 17.6466755, 77.8004163, 'first'),
('C-115', 17.6466421, 77.8003176, 'first'),
('C-116', 17.6466144, 77.8002764, 'first'),
('C-105 student entry for electrical lab beside wheelchair accessibility', 17.6465965, 77.800308, 'first'),
('C-105 staff entry for electrical lab opposite staircase', 17.6466409, 77.8004406, 'first'),
('C-106 student entry for chemistry lab beside faculty entry of C-105 and opposite staircase', 17.6466314, 77.8004787, 'first'),
('C-106 staff entry for chemistry lab beside restroom and staircase', 17.6466122, 77.8004649, 'first'),
('Restroom first floor', 17.6466536, 77.8006048, 'first'),
('Staircase beside restroom first floor', 17.6466378, 77.8006015, 'first'),
('Staircase opposite to C-105 staff entry and C-106 student entry', 17.6466924, 77.8004157, 'first'),
('C-103 near wheelchair accessibility', 17.6463865, 77.8004998, 'first'),
('C-103 near C-104', 17.6463985, 77.8005005, 'first'),
('C-104 near C-103', 17.6464035, 77.8005831, 'first'),
('C-104 near deadend', 17.6463939, 77.8006119, 'first'),
('C-101', 17.6464129, 77.8002656, 'first'),
('C-102 near wheelchair accessibility', 17.6464166, 77.8003385, 'first'),
('C-102 near staircase', 17.6464403, 77.8003379, 'first'),
('Pathway connecting from C-105 to C-102', 17.646737, 77.8002323, 'first'),
('Pathway connecting from C-102 to C-105', 17.6463091, 77.8004526, 'first'),
('Staircase near C-103', 17.6464069, 77.8004462, 'first'),
('Pathway connecting from C-001 to C-005', 17.64625842, 77.8000059, 'ground'),
('Pathway connecting from C-005 to C-001', 17.6466908, 77.800294, 'ground');

-- Table for Student/Faculty Schedules
CREATE TABLE `schedules` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `role` varchar(50) NOT NULL,
  `day` int(1) NOT NULL COMMENT '0=Sunday, 1=Monday, etc.',
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `class_name` varchar(100) NOT NULL,
  `location_name` varchar(100) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `location_name` (`location_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Insert sample schedules
-- ** FIXED THE C-102 LOCATION NAME **
INSERT INTO `schedules` (`role`, `day`, `start_time`, `end_time`, `class_name`, `location_name`) VALUES
('student', 0, '21:00:00', '22:30:00', 'Test Class 1', 'C-101'),
('student', 0, '23:00:00', '23:30:00', 'Test Class 2', 'C-102 near staircase');

-- Table for all pre-calculated paths from your Python script
CREATE TABLE `paths` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `start_node` varchar(100) NOT NULL,
  `end_node` varchar(100) NOT NULL,
  `path` text NOT NULL,
  `distance` double NOT NULL,
  PRIMARY KEY (`id`),
  KEY `start_node` (`start_node`),
  KEY `end_node` (`end_node`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Add foreign key constraints
ALTER TABLE `schedules`
  ADD CONSTRAINT `schedules_ibfk_1` FOREIGN KEY (`location_name`) REFERENCES `locations` (`name`);