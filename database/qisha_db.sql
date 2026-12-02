-- =====================================================================
-- Qisha database (qisha_db)
-- Import this file in phpMyAdmin: Import tab -> choose file -> Go.
-- It creates the database, the 4 tables, their relationships and sample data.
--
-- Tables and relationships:
--   categories  1 --- *  users      (a supplier offers one service category)
--   categories  1 --- *  requests   (every request belongs to one category)
--   users       1 --- *  requests   (an organizer posts many requests)
--   requests    1 --- *  quotes     (a request receives many quotes)
--   users       1 --- *  quotes     (a supplier sends many quotes)
--
-- All demo accounts use the password:  Qisha@2026
-- =====================================================================

DROP DATABASE IF EXISTS qisha_db;
SET NAMES utf8mb4;   -- read this file as UTF-8 so the Arabic text is stored correctly
CREATE DATABASE qisha_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE qisha_db;

-- ---------- categories: the services people can request ----------
CREATE TABLE categories (
  id      INT AUTO_INCREMENT PRIMARY KEY,
  name_en VARCHAR(60)  NOT NULL,
  name_ar VARCHAR(60)  NOT NULL,
  image   VARCHAR(100) NOT NULL DEFAULT 'sa-coffee.jpg'
) ENGINE=InnoDB;

-- ---------- users: organizers, suppliers and admins ----------
CREATE TABLE users (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(80)  NOT NULL,
  email       VARCHAR(120) NOT NULL UNIQUE,
  password    VARCHAR(255) NOT NULL,              -- stored with password_hash(), never plain text
  role        ENUM('organizer','supplier','admin') NOT NULL DEFAULT 'organizer',
  city        VARCHAR(40)  NOT NULL,
  phone       VARCHAR(20)  NOT NULL,
  category_id INT NULL,                           -- only suppliers have a service category
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------- requests: what an organizer needs ----------
CREATE TABLE requests (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  user_id     INT NOT NULL,
  category_id INT NOT NULL,
  title       VARCHAR(120) NOT NULL,
  description TEXT NOT NULL,
  city        VARCHAR(40)  NOT NULL,
  quantity    INT NOT NULL,
  budget      DECIMAL(10,2) NOT NULL,
  deadline    DATE NOT NULL,
  status      ENUM('open','closed','cancelled') NOT NULL DEFAULT 'open',
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id)     REFERENCES users(id)      ON DELETE CASCADE,
  FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ---------- quotes: a supplier's price for a request ----------
CREATE TABLE quotes (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  request_id    INT NOT NULL,
  supplier_id   INT NOT NULL,
  price         DECIMAL(10,2) NOT NULL,
  delivery_days INT NOT NULL,
  message       VARCHAR(500) NOT NULL,
  status        ENUM('pending','accepted','rejected') NOT NULL DEFAULT 'pending',
  created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY one_quote_per_supplier (request_id, supplier_id),
  FOREIGN KEY (request_id)  REFERENCES requests(id) ON DELETE CASCADE,
  FOREIGN KEY (supplier_id) REFERENCES users(id)    ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================================
-- Sample data
-- =====================================================================
INSERT INTO categories (id, name_en, name_ar, image) VALUES
(1, 'Hospitality & coffee', 'الضيافة والقهوة',        'sa-coffee.jpg'),
(2, 'Gifts & dates',        'الهدايا والتمور',        'sa-datesgift.jpg'),
(3, 'Printing & signage',   'الطباعة واللوحات',        'printing-color.jpg'),
(4, 'Photography',          'التصوير',                'photography.jpg'),
(5, 'Event & booth setup',  'تجهيز الفعاليات والأجنحة', 'booth.jpg'),
(6, 'Sound & lighting',     'الصوت والإضاءة',          'sound.jpg');

-- password for everyone below: Qisha@2026
SET @pw = '$2y$10$4mCPkItofx7gZgUP8a77w.pUOGOvKqLqeZOY5S3bufwMxQ4wjEZPC';

INSERT INTO users (id, name, email, password, role, city, phone, category_id) VALUES
(1,  'Qisha Admin',         'admin@qisha.test',     @pw, 'admin',     'Riyadh', '0500000001', NULL),
(2,  'Sara Al-Qahtani',     'sara@qisha.test',      @pw, 'organizer', 'Riyadh', '0551234501', NULL),
(3,  'KSU Business Club',   'club@qisha.test',      @pw, 'organizer', 'Riyadh', '0551234502', NULL),
(4,  'Faisal Events',       'faisal@qisha.test',    @pw, 'organizer', 'Jeddah', '0551234503', NULL),
(5,  'Bait Al-Qahwa',       'qahwa@qisha.test',     @pw, 'supplier',  'Riyadh', '0561111001', 1),
(6,  'Al-Dar Hospitality',  'aldar@qisha.test',     @pw, 'supplier',  'Riyadh', '0561111002', 1),
(7,  'Najd Gifts',          'najdgifts@qisha.test', @pw, 'supplier',  'Riyadh', '0561111003', 2),
(8,  'Red Sea Print',       'print@qisha.test',     @pw, 'supplier',  'Jeddah', '0561111004', 3),
(9,  'Lens & Light Studio', 'lens@qisha.test',      @pw, 'supplier',  'Jeddah', '0561111005', 4),
(10, 'Najd Events',         'najdevents@qisha.test',@pw, 'supplier',  'Riyadh', '0561111006', 5),
(11, 'Oasis Sound',         'oasis@qisha.test',     @pw, 'supplier',  'AlUla',  '0561111007', 6),
(12, 'Hejaz Print House',   'hejaz@qisha.test',     @pw, 'supplier',  'Jeddah', '0561111008', 3);

INSERT INTO requests (id, user_id, category_id, title, description, city, quantity, budget, deadline, status) VALUES
(1,  2, 1, 'Coffee & dates for a graduation, 150 guests', 'Saudi coffee, premium dates and two hosts for a family graduation party in the evening. Tables are ready, we only need the service.', 'Riyadh', 150, 6000, '2026-12-20', 'open'),
(2,  3, 1, 'Saudi coffee station, 2 days',                'A coffee corner with a dallah setup for our career fair. Around 300 visitors a day, 10am to 4pm.', 'Riyadh', 600, 3200, '2026-12-28', 'open'),
(3,  3, 3, 'Roll-up banners x6 for a career fair',        'Six roll-up banners, 85x200 cm, full colour, with carry bags. Artwork is ready as PDF.', 'Riyadh', 6, 1400, '2026-12-18', 'open'),
(4,  4, 4, 'Graduation photographer, 4 hours',            'One photographer for a graduation ceremony and group photos. Edited photos within one week.', 'Jeddah', 1, 1800, '2026-12-22', 'open'),
(5,  4, 2, 'Gift boxes with dates x120',                  '120 small gift boxes with stuffed dates and a printed thank-you card for conference guests.', 'Jeddah', 120, 4600, '2027-01-05', 'open'),
(6,  2, 6, 'Outdoor stage lighting, one evening',          'Lighting and a small sound system for an outdoor evening event of about 80 people.', 'AlUla', 1, 7500, '2027-01-10', 'open'),
(7,  3, 5, 'Booth setup for a university expo, 3x3 m',     'Build and remove a 3x3 m booth with a counter, two chairs, a screen stand and a printed back wall.', 'Riyadh', 1, 5200, '2027-01-12', 'open'),
(8,  4, 3, 'A3 posters x50 and table cards',               'Fifty A3 posters on matte paper and 30 folded table cards for a charity dinner.', 'Jeddah', 80, 900, '2026-12-16', 'open'),
(9,  2, 4, 'Product photos for a home bakery',             'About 25 products on a white background, plus 5 lifestyle shots for Instagram.', 'Riyadh', 30, 1200, '2026-12-30', 'open'),
(10, 3, 2, 'Welcome gifts for 40 speakers',                'Premium gift box with dates, Saudi coffee and a branded notebook for each speaker.', 'Riyadh', 40, 3800, '2027-01-08', 'open'),
(11, 4, 1, 'Hospitality for a wedding reception',          'Coffee, tea and dates service for 250 guests with four hosts, women\'s section.', 'Jeddah', 250, 9000, '2026-12-12', 'closed'),
(12, 2, 6, 'Sound system for a club meeting',              'Two speakers and two wireless microphones for a two-hour meeting in a hall.', 'Riyadh', 1, 700, '2026-12-08', 'closed');

INSERT INTO quotes (request_id, supplier_id, price, delivery_days, message, status) VALUES
(1, 6,  5400, 3, 'Coffee, dates and 2 hosts in traditional dress. Cups and thermoses included.', 'pending'),
(1, 5,  4850, 2, 'Saudi coffee, premium Sukkari dates and 2 hosts. We have done 40+ graduations.', 'pending'),
(1, 10, 5900, 4, 'Full setup with a decorated coffee corner, 3 hosts and cleanup after the event.', 'pending'),
(2, 5,  3000, 2, 'Two-day coffee station with a dallah display and one barista per shift.', 'pending'),
(2, 6,  3150, 3, 'Coffee and tea station, two hosts, cups and dates for 600 visitors.', 'pending'),
(3, 8,  1250, 4, 'Six roll-ups with premium stands and bags. Free proof before printing.', 'pending'),
(3, 12, 1320, 3, 'Ready in 3 days, delivery to the venue in Riyadh included.', 'pending'),
(4, 9,  1650, 7, 'One photographer, 4 hours, around 300 edited photos in a private online gallery.', 'pending'),
(5, 7,  4300, 6, 'Kraft boxes with 6 stuffed dates each and your printed card. Samples available.', 'pending'),
(6, 11, 6900, 5, 'LED wash lights, two speakers and a technician for the whole evening.', 'pending'),
(7, 10, 4950, 6, 'Booth build with counter and printed back wall. Setup the night before.', 'pending'),
(8, 8,  820,  3, 'Posters on 170g matte paper, table cards on 300g card.', 'pending'),
(8, 12, 870,  2, 'Two-day delivery. Matte finish, cut and folded.', 'pending'),
(9, 9,  1100, 5, '25 product photos and 5 lifestyle shots, edited and ready for Instagram.', 'pending'),
(10, 7, 3600, 7, 'Wooden boxes, Ajwa dates, Saudi coffee pack and your branded notebook.', 'pending'),
(11, 6, 8500, 3, 'Four hosts, coffee, tea and dates service for 250 guests.', 'accepted'),
(11, 5, 8900, 3, 'Full hospitality team with premium dates.', 'rejected'),
(12, 11, 650, 1, 'Two speakers and two wireless mics with setup.', 'accepted');
