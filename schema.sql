-- TraPic database. Import in phpMyAdmin (select your database first).
CREATE TABLE IF NOT EXISTS users(
  id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL, email VARCHAR(150) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL, role ENUM('user','admin') DEFAULT 'user', location VARCHAR(120) DEFAULT 'Cebu City',
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE IF NOT EXISTS signs(
  id INT AUTO_INCREMENT PRIMARY KEY, slug VARCHAR(60) NOT NULL UNIQUE, name VARCHAR(100) NOT NULL,
  category ENUM('Regulatory','Warning','Informational','Traffic Light') NOT NULL,
  meaning TEXT, warning TEXT, rule TEXT, image VARCHAR(150) DEFAULT NULL);
CREATE TABLE IF NOT EXISTS scans(
  id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, sign_id INT NULL, label VARCHAR(100),
  confidence DECIMAL(5,2) DEFAULT 0, image_path VARCHAR(200), location VARCHAR(120), saved TINYINT DEFAULT 0,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE, FOREIGN KEY(sign_id) REFERENCES signs(id) ON DELETE SET NULL);
CREATE TABLE IF NOT EXISTS posts(
  id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, title VARCHAR(120) NOT NULL,
  category VARCHAR(30) DEFAULT 'Regulatory', description TEXT, location VARCHAR(120), image_path VARCHAR(200),
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE);
CREATE TABLE IF NOT EXISTS comments(
  id INT AUTO_INCREMENT PRIMARY KEY, post_id INT NOT NULL, user_id INT NOT NULL, body TEXT NOT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY(post_id) REFERENCES posts(id) ON DELETE CASCADE, FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE);
CREATE TABLE IF NOT EXISTS likes(
  post_id INT NOT NULL, user_id INT NOT NULL, PRIMARY KEY(post_id,user_id),
  FOREIGN KEY(post_id) REFERENCES posts(id) ON DELETE CASCADE, FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE);
CREATE TABLE IF NOT EXISTS reports(
  id INT AUTO_INCREMENT PRIMARY KEY, post_id INT NOT NULL, user_id INT NOT NULL, reason VARCHAR(120) NOT NULL,
  status ENUM('Pending','Received','Resolved') DEFAULT 'Pending', created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY(post_id) REFERENCES posts(id) ON DELETE CASCADE);

-- Admin accounts are created through Supabase Auth and promoted securely in public.profiles.

-- Sign info. "slug" MUST match the class names in your trained model (see README).
INSERT IGNORE INTO signs(slug,name,category,meaning,warning,rule) VALUES
('stop','Stop Sign','Regulatory','You must come to a complete stop before proceeding.','Do not proceed until it is safe to do so.','Follow the stop sign and yield to other road users.'),
('yield','Yield Sign','Regulatory','Slow down and give way to traffic on the road you are entering.','Be ready to stop if other vehicles or pedestrians are approaching.','Give right of way to vehicles already on the main road.'),
('no-entry','No Entry','Regulatory','Vehicles are not allowed to enter this road.','Entering a one-way road from the wrong direction can cause head-on collisions.','Do not enter. Find another route.'),
('no-parking','No Parking','Regulatory','Parking is prohibited in this area.','Illegally parked vehicles may be towed or ticketed.','Do not park where this sign is posted.'),
('no-u-turn','No U-Turn','Regulatory','U-turns are prohibited at this location.','Making a U-turn here is dangerous and may result in a violation.','Continue on your lane or use the designated U-turn slot.'),
('speed-limit','Speed Limit','Regulatory','Shows the maximum speed allowed on this road.','Driving over the limit increases crash risk and may result in a fine.','Never exceed the posted speed limit.'),
('no-jaywalking','No Jaywalking','Regulatory','Pedestrians must not cross the road at this spot.','Crossing outside the designated area is dangerous and may be penalized.','Use the nearest pedestrian lane or overpass.'),
('pedestrian-crossing','Pedestrian Crossing','Warning','Pedestrians may be crossing the road ahead.','Slow down and be ready to stop for people crossing.','Give way to pedestrians on the crossing.'),
('school-zone','School Zone','Warning','A school is nearby and children may be crossing.','Watch for children, especially during school hours.','Reduce speed and stay alert in school zones.'),
('slippery-road','Slippery Road','Warning','The road may be slippery when wet.','Sudden braking or sharp turns may cause skidding.','Reduce speed and keep a safe distance.'),
('rotary','Rotary Movement','Informational','Traffic moves in the direction shown around the rotunda.','Watch for vehicles entering and exiting the rotunda.','Follow the arrow direction and give way when required.'),
('red-light','Red Light','Traffic Light','Stop. Do not cross the intersection.','Running a red light is a violation and can cause serious accidents.','Stop behind the stop line until the light turns green.'),
('yellow-light','Yellow Light','Traffic Light','The signal is about to turn red. Prepare to stop.','Do not speed up to beat the light.','Stop if it is safe to do so; otherwise clear the intersection carefully.'),
('green-light','Green Light','Traffic Light','You may proceed if the way is clear.','Check for pedestrians and vehicles still clearing the intersection.','Go only when the intersection is safe.');


-- Direct messages between registered TraPic users.
CREATE TABLE IF NOT EXISTS messages(
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  sender_id INT NOT NULL,
  recipient_id INT NOT NULL,
  body TEXT NOT NULL,
  read_at DATETIME DEFAULT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_messages_sender_recipient (sender_id, recipient_id, id),
  INDEX idx_messages_recipient_sender (recipient_id, sender_id, id),
  FOREIGN KEY(sender_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY(recipient_id) REFERENCES users(id) ON DELETE CASCADE
);
