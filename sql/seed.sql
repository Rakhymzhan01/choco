-- Test data for Choco. Run after schema.sql. Dates are relative to today so the date reports always have data.

INSERT INTO categories (id, name, icon, sort_order) VALUES
    ('pools', 'Pools', '🏊', 1),
    ('kids', 'Kids', '🎠', 2),
    ('spa', 'Spa & Saunas', '🧖', 3),
    ('travel', 'Travel & Hotels', '🏨', 4),
    ('fun', 'Entertainment', '🎤', 5),
    ('medical', 'Medicine', '🩺', 6),
    ('sport', 'Sport', '🏋️', 7),
    ('beauty', 'Beauty', '💅', 8),
    ('food', 'Food', '🍕', 9),
    ('services', 'Services & Goods', '🛠️', 10);

INSERT INTO districts (name) VALUES
    ('Almaly'),
    ('Auezov'),
    ('Bostandyk'),
    ('Medeu'),
    ('Alatau'),
    ('Zhetysu'),
    ('Turksib'),
    ('Nauryzbay');

INSERT INTO users (first_name, last_name, email, password_hash, role, phone, dob, created_at) VALUES
    ('Admin', 'Choco', 'admin@choco.kz', '$2y$12$mU.VTk6nradni.3yAOBUfODuP5F8aUMjK4t6DclFEFqShF/bbnlmm', 'admin', '+77010000001', '1990-05-12', now() - interval '200 days'),
    ('Yerassyl', 'Kaiyrzhan', 'demo@choco.kz', '$2y$12$buAqAWDNtSesr8Q6.f9myugInqaizyOAzJy3ZgdkU2iw5YMxW59Gq', 'user', '+77010000002', '2004-03-21', now() - interval '170 days'),
    ('Aigerim', 'Sadykova', 'aigerim@mail.kz', '$2y$12$ZN6dSRmNruVWcV0cmLZl0eAOfnpWhwUQf7s.u1EvBSVRP9tRNboFS', 'user', '+77010000003', '1998-11-02', now() - interval '150 days'),
    ('Dana', 'Nurlan', 'dana@mail.kz', '$2y$12$mZ5OLr9GYCtFTgRZLPEC2Oi/r5d1OtWN7Y2IMtMDDas.g24Xq1dD.', 'user', '+77010000004', '2001-07-19', now() - interval '120 days'),
    ('Marat', 'Bekov', 'marat@mail.kz', '$2y$12$zIyrgphHnrHh.lR6ShOxQej32XZ3VX4t3AWNaExv97MFtN1ZEZM46', 'user', '+77010000005', '1995-01-30', now() - interval '90 days'),
    ('Aliya', 'Omarova', 'aliya@mail.kz', '$2y$12$167dRkYAzm5gfqyvdAzDy.Gp7Lv0nH/eMz7nColEiyZvYxcsSlSqi', 'user', '+77010000006', '2000-09-09', now() - interval '60 days'),
    ('Timur', 'Zhaksylyk', 'timur@mail.kz', '$2y$12$EPWlkQntHyoaqDmsQ0fOwOeiGCvdwrXZw9b2TDy9q.Ac9O3ElqlV2', 'user', '+77010000007', '1992-12-25', now() - interval '25 days');

INSERT INTO merchants (name, address, phone) VALUES
    ('Aqua Oasis Pool Club', 'Almaty, Dostyk Ave 120', '+77272000000'),
    ('Jump Planet', 'Almaty, Abay Ave 44', '+77272013711'),
    ('Steam & Stone Spa', 'Almaty, Furmanov St 87', '+77272027422'),
    ('Alpine Lodge', 'Almaty, Al-Farabi Ave 77', '+77272041133'),
    ('Mic Drop Karaoke', 'Almaty, Rozybakiev St 247', '+77272054844'),
    ('MedScan Clinic', 'Almaty, Seifullin Ave 410', '+77272068555'),
    ('IronForm Fitness', 'Almaty, Tole Bi St 59', '+77272082266'),
    ('Lumiere Beauty Studio', 'Almaty, Zhandosov St 1', '+77272095977'),
    ('Napoli Corner', 'Almaty, Timiryazev St 15', '+77272109688'),
    ('CleanDrive Detailing', 'Almaty, Raiymbek Ave 212', '+77272123399'),
    ('Clay & Co. Studio', 'Almaty, Satpayev St 30', '+77272137110'),
    ('SmileLab Dentistry', 'Almaty, Nauryzbay Batyr St 8', '+77272150821');

INSERT INTO deals (merchant_id, category_id, district_id, title, description, features, conditions, old_price, price, image, valid_until, created_at) VALUES
    (1, 'pools', (SELECT id FROM districts WHERE name = 'Bostandyk'), 'Full-day pool pass for adults and kids', 'Spend the whole day at one of the largest swimming complexes in Almaty. The pass includes access to the main 25 m pool, the kids'' pool and the sun terrace.', 'Access to adult and kids'' pools
Free lockers and showers
Open daily 08:00 – 22:00
Towel rental available on site', 'One pass per person. Children under 5 enter free with an adult. Swimming caps are mandatory.', 5000, 2500, 'images/deals/photo-01.jpg', current_date + 70, now() - interval '193 days'),
    (2, 'kids', (SELECT id FROM districts WHERE name = 'Almaly'), 'Trampoline park: 2 hours of jumping', 'Two hours of non-stop fun on 60+ connected trampolines, foam pit, dodgeball court and a ninja track. Perfect for kids and teens.', '60+ trampolines
Foam pit and ninja track
Special anti-slip socks included
Coach on every zone', 'Booking 1 day in advance is recommended. Minimum age 4. Parents must sign a waiver.', 4500, 2700, 'images/deals/photo-02.jpg', current_date + 25, now() - interval '186 days'),
    (3, 'spa', (SELECT id FROM districts WHERE name = 'Auezov'), 'Finnish sauna + hammam for up to 4 people (2 hours)', 'A private spa suite with a Finnish sauna, a Turkish hammam, a plunge pool and a lounge zone with herbal tea.', 'Private suite for up to 4 guests
Finnish sauna + hammam
Herbal tea and fruit plate
Sheets and slippers included', 'Advance booking required. Valid Monday – Thursday. Not combinable with other offers.', 24000, 12000, 'images/deals/photo-03.jpg', '2027-02-28', now() - interval '179 days'),
    (4, 'travel', (SELECT id FROM districts WHERE name = 'Medeu'), '3 nights in a mountain-view hotel at Shymbulak', 'Three relaxing nights for two in a cozy double room with panoramic mountain views, breakfast included, five minutes from the ski lift.', 'Double room with mountain view
Daily breakfast for two
Free parking and Wi-Fi
Ski storage room', 'Valid for 2 adults. Subject to availability; not valid on public holidays.', 120000, 78000, 'images/deals/photo-04.jpg', '2027-04-15', now() - interval '172 days'),
    (5, 'fun', (SELECT id FROM districts WHERE name = 'Zhetysu'), 'Karaoke room for 6 with a snack set (2 hours)', 'A private karaoke room with 50,000+ songs in Kazakh, Russian, English and Korean, a light show and a snack set for the whole group.', 'Room for up to 6 guests
50,000+ songs
Snack set and soft drinks
Professional sound system', 'Booking required. Valid Sunday – Thursday before 20:00.', 18000, 9900, 'images/deals/photo-05.jpg', current_date + 14, now() - interval '165 days'),
    (6, 'medical', (SELECT id FROM districts WHERE name = 'Alatau'), 'MRI check: brain + cervical spine', 'A 3 Tesla MRI scan of the brain and cervical spine with a radiologist''s written conclusion and a digital copy of the images.', '3 Tesla MRI scanner
Radiologist conclusion included
Images on disk or by email
Results within 24 hours', 'Appointment required. Bring your ID. Contraindications must be discussed with the doctor.', 38000, 22800, 'images/deals/photo-06.jpg', '2027-05-31', now() - interval '158 days'),
    (7, 'sport', (SELECT id FROM districts WHERE name = 'Medeu'), '1-month gym membership + 2 personal trainings', 'A full month of unlimited access to the gym and group classes plus two personal sessions with a certified coach.', 'Unlimited gym access
Group classes: yoga, cross-training
2 personal trainings
Locker room and sauna', 'For new clients only. Membership activates on the first visit within 30 days.', 30000, 15000, 'images/deals/photo-07.jpg', '2027-02-15', now() - interval '151 days'),
    (8, 'beauty', (SELECT id FROM districts WHERE name = 'Bostandyk'), 'Gel manicure + pedicure with coating', 'Hardware manicure and pedicure with premium gel polish, including nail shaping and a hand massage.', 'Hardware manicure + pedicure
Premium gel polish
Hand massage
Sterile single-use tools', 'Booking by phone. Nail extensions and removal are charged separately.', 14000, 6900, 'images/deals/photo-08.jpg', '2027-03-15', now() - interval '144 days'),
    (9, 'food', (SELECT id FROM districts WHERE name = 'Almaly'), 'Set menu: 2 pizzas + 2 drinks', 'Two 32 cm wood-fired pizzas of your choice and two soft drinks or lemonades. Dine in or take away.', '2 pizzas of your choice
2 drinks
Wood-fired oven
Dine in or takeaway', 'Valid daily until 17:00. Premium pizzas have a small surcharge.', 11000, 5500, 'images/deals/photo-09.jpg', current_date + 40, now() - interval '137 days'),
    (10, 'services', (SELECT id FROM districts WHERE name = 'Turksib'), 'Car interior dry cleaning (sedan or crossover)', 'Deep cleaning of seats, carpets, ceiling and plastic with professional extractors, plus an ozone treatment against odors.', 'Seats, carpets and ceiling
Plastic restoration
Ozone treatment
Takes about 3 hours', 'Prior appointment required. SUVs and minivans have a 5,000 ₸ surcharge.', 25000, 14900, 'images/deals/photo-10.jpg', '2027-04-30', now() - interval '130 days'),
    (11, 'fun', (SELECT id FROM districts WHERE name = 'Alatau'), 'Pottery masterclass for two with tea', 'A relaxed 2.5 hour masterclass where you will make your own ceramic cup or bowl on the potter''s wheel, guided by a professional ceramist.', 'Potter''s wheel session for 2
All materials included
Tea and sweets
Pieces fired and ready in 2 weeks', 'Booking 3 days in advance. Minimum age 12.', 16000, 8800, 'images/deals/photo-11.jpg', '2027-03-01', now() - interval '123 days'),
    (12, 'medical', (SELECT id FROM districts WHERE name = 'Auezov'), 'Dental hygiene: ultrasonic cleaning + Air Flow', 'Professional teeth cleaning with ultrasound and Air Flow, polishing and fluoride coating. Includes a dentist consultation.', 'Ultrasonic scaling
Air Flow stain removal
Polishing and fluoride
Dentist consultation', 'One visit per person. Appointment required.', 22000, 9900, 'images/deals/photo-12.jpg', '2027-06-30', now() - interval '116 days');

INSERT INTO deals (merchant_id, category_id, district_id, title, description, features, conditions, old_price, price, image, valid_until) VALUES
    (3, 'spa', 1, 'Stone massage for one (60 minutes)', 'A relaxing hot stone massage for the back and shoulders with aroma oils.', E'Hot basalt stones\nAroma oils\nTea after the session', 'Booking 1 day in advance.', 15000, 9000, 'images/deals/photo-13.jpg', current_date + 120);

INSERT INTO orders (user_id, status, usage_date, usage_time, people, phone, comment, payment, total, created_at) VALUES
    (2, 'Completed', current_date + -53, '19:30', 1, '+77010000002', '', 'Kaspi', 15000, now() - interval '84 days'),
    (2, 'Completed', current_date + -6, '18:00', 4, '+77010000002', '', 'Card', 5500, now() - interval '151 days'),
    (2, 'Completed', current_date + -53, '19:30', 1, '+77010000002', '', 'Card', 16500, now() - interval '63 days'),
    (2, 'Completed', current_date + -15, '10:00', 2, '+77010000002', '', 'Kaspi', 44700, now() - interval '163 days'),
    (5, 'Pending', current_date + 8, '12:30', 1, '+77010000005', '', 'Cash at venue', 29800, now() - interval '38 days'),
    (6, 'Pending', current_date + -46, '10:00', 1, '+77010000006', '', 'Cash at venue', 22800, now() - interval '165 days'),
    (3, 'Completed', current_date + -51, '12:30', 2, '+77010000003', '', 'Card', 112000, now() - interval '129 days'),
    (6, 'Completed', current_date + -49, '15:00', 2, '+77010000006', '', 'Kaspi', 59400, now() - interval '78 days'),
    (5, 'Completed', current_date + 17, '15:00', 4, '+77010000005', '', 'Cash at venue', 11000, now() - interval '12 days'),
    (5, 'Cancelled', current_date + 13, '10:00', 1, '+77010000005', '', 'Cash at venue', 29700, now() - interval '19 days'),
    (7, 'Completed', current_date + -40, '10:00', 4, '+77010000007', '', 'Card', 100500, now() - interval '81 days'),
    (3, 'Confirmed', current_date + -26, '18:00', 1, '+77010000003', '', 'Card', 9900, now() - interval '75 days'),
    (5, 'Completed', current_date + -44, '18:00', 2, '+77010000005', '', 'Card', 69000, now() - interval '104 days'),
    (2, 'Completed', current_date + -7, '19:30', 2, '+77010000002', '', 'Kaspi', 78000, now() - interval '47 days'),
    (4, 'Pending', current_date + 19, '19:30', 3, '+77010000004', '', 'Card', 30000, now() - interval '3 days'),
    (7, 'Confirmed', current_date + -26, '18:00', 1, '+77010000007', '', 'Kaspi', 20700, now() - interval '133 days'),
    (7, 'Completed', current_date + -29, '12:30', 1, '+77010000007', '', 'Kaspi', 78000, now() - interval '104 days'),
    (6, 'Pending', current_date + -3, '15:00', 1, '+77010000006', '', 'Card', 2500, now() - interval '15 days'),
    (3, 'Completed', current_date + -8, '18:00', 4, '+77010000003', '', 'Kaspi', 71300, now() - interval '159 days'),
    (5, 'Cancelled', current_date + -22, '15:00', 4, '+77010000005', '', 'Cash at venue', 12000, now() - interval '81 days'),
    (3, 'Completed', current_date + -45, '19:30', 1, '+77010000003', '', 'Cash at venue', 156000, now() - interval '134 days'),
    (4, 'Pending', current_date + -24, '12:30', 3, '+77010000004', '', 'Card', 19800, now() - interval '166 days'),
    (6, 'Confirmed', current_date + -48, '12:30', 2, '+77010000006', '', 'Cash at venue', 86800, now() - interval '140 days'),
    (5, 'Confirmed', current_date + -17, '12:30', 3, '+77010000005', '', 'Kaspi', 5000, now() - interval '93 days'),
    (7, 'Confirmed', current_date + -13, '15:00', 2, '+77010000007', '', 'Kaspi', 80700, now() - interval '91 days'),
    (6, 'Cancelled', current_date + -6, '10:00', 4, '+77010000006', '', 'Cash at venue', 13800, now() - interval '158 days'),
    (3, 'Completed', current_date + -52, '18:00', 4, '+77010000003', '', 'Kaspi', 30000, now() - interval '124 days'),
    (7, 'Completed', current_date + -6, '19:30', 4, '+77010000007', '', 'Cash at venue', 12000, now() - interval '23 days'),
    (3, 'Cancelled', current_date + -42, '10:00', 2, '+77010000003', '', 'Kaspi', 43600, now() - interval '158 days'),
    (3, 'Completed', current_date + -11, '12:30', 3, '+77010000003', '', 'Kaspi', 9900, now() - interval '56 days'),
    (6, 'Confirmed', current_date + -43, '19:30', 4, '+77010000006', '', 'Cash at venue', 5000, now() - interval '109 days'),
    (3, 'Confirmed', current_date + -50, '12:30', 1, '+77010000003', '', 'Card', 5500, now() - interval '138 days'),
    (3, 'Completed', current_date + 10, '19:30', 1, '+77010000003', '', 'Card', 36800, now() - interval '38 days'),
    (3, 'Pending', current_date + -2, '10:00', 4, '+77010000003', '', 'Kaspi', 8100, now() - interval '72 days');

INSERT INTO order_items (order_id, deal_id, title, price, qty) VALUES
    (1, 7, '1-month gym membership + 2 personal trainings', 15000, 1),
    (2, 9, 'Set menu: 2 pizzas + 2 drinks', 5500, 1),
    (3, 9, 'Set menu: 2 pizzas + 2 drinks', 5500, 3),
    (4, 10, 'Car interior dry cleaning (sedan or crossover)', 14900, 3),
    (5, 10, 'Car interior dry cleaning (sedan or crossover)', 14900, 2),
    (6, 6, 'MRI check: brain + cervical spine', 22800, 1),
    (7, 6, 'MRI check: brain + cervical spine', 22800, 3),
    (7, 8, 'Gel manicure + pedicure with coating', 6900, 2),
    (7, 10, 'Car interior dry cleaning (sedan or crossover)', 14900, 2),
    (8, 6, 'MRI check: brain + cervical spine', 22800, 1),
    (8, 8, 'Gel manicure + pedicure with coating', 6900, 1),
    (8, 5, 'Karaoke room for 6 with a snack set (2 hours)', 9900, 3),
    (9, 9, 'Set menu: 2 pizzas + 2 drinks', 5500, 2),
    (10, 5, 'Karaoke room for 6 with a snack set (2 hours)', 9900, 3),
    (11, 5, 'Karaoke room for 6 with a snack set (2 hours)', 9900, 1),
    (11, 7, '1-month gym membership + 2 personal trainings', 15000, 3),
    (11, 6, 'MRI check: brain + cervical spine', 22800, 2),
    (12, 12, 'Dental hygiene: ultrasonic cleaning + Air Flow', 9900, 1),
    (13, 3, 'Finnish sauna + hammam for up to 4 people (2 hours)', 12000, 2),
    (13, 7, '1-month gym membership + 2 personal trainings', 15000, 3),
    (14, 4, '3 nights in a mountain-view hotel at Shymbulak', 78000, 1),
    (15, 7, '1-month gym membership + 2 personal trainings', 15000, 2),
    (16, 8, 'Gel manicure + pedicure with coating', 6900, 3),
    (17, 4, '3 nights in a mountain-view hotel at Shymbulak', 78000, 1),
    (18, 1, 'Full-day pool pass for adults and kids', 2500, 1),
    (19, 3, 'Finnish sauna + hammam for up to 4 people (2 hours)', 12000, 2),
    (19, 11, 'Pottery masterclass for two with tea', 8800, 2),
    (19, 5, 'Karaoke room for 6 with a snack set (2 hours)', 9900, 3),
    (20, 3, 'Finnish sauna + hammam for up to 4 people (2 hours)', 12000, 1),
    (21, 4, '3 nights in a mountain-view hotel at Shymbulak', 78000, 2),
    (22, 12, 'Dental hygiene: ultrasonic cleaning + Air Flow', 9900, 2),
    (23, 11, 'Pottery masterclass for two with tea', 8800, 1),
    (23, 4, '3 nights in a mountain-view hotel at Shymbulak', 78000, 1),
    (24, 1, 'Full-day pool pass for adults and kids', 2500, 2),
    (25, 2, 'Trampoline park: 2 hours of jumping', 2700, 1),
    (25, 4, '3 nights in a mountain-view hotel at Shymbulak', 78000, 1),
    (26, 8, 'Gel manicure + pedicure with coating', 6900, 2),
    (27, 7, '1-month gym membership + 2 personal trainings', 15000, 2),
    (28, 3, 'Finnish sauna + hammam for up to 4 people (2 hours)', 12000, 1),
    (29, 11, 'Pottery masterclass for two with tea', 8800, 1),
    (29, 6, 'MRI check: brain + cervical spine', 22800, 1),
    (29, 3, 'Finnish sauna + hammam for up to 4 people (2 hours)', 12000, 1),
    (30, 5, 'Karaoke room for 6 with a snack set (2 hours)', 9900, 1),
    (31, 1, 'Full-day pool pass for adults and kids', 2500, 2),
    (32, 9, 'Set menu: 2 pizzas + 2 drinks', 5500, 1),
    (33, 10, 'Car interior dry cleaning (sedan or crossover)', 14900, 1),
    (33, 2, 'Trampoline park: 2 hours of jumping', 2700, 2),
    (33, 9, 'Set menu: 2 pizzas + 2 drinks', 5500, 3),
    (34, 2, 'Trampoline park: 2 hours of jumping', 2700, 3);

INSERT INTO coupon_codes (order_item_id, code) VALUES
    (1, 'CHK-1009KJ'),
    (2, 'CHK-1013EH'),
    (3, 'CHK-1022JH'),
    (3, 'CHK-1031DJ'),
    (3, 'CHK-1036JD'),
    (4, 'CHK-1044CG'),
    (4, 'CHK-1046GH'),
    (4, 'CHK-1052BD'),
    (5, 'CHK-1059BD'),
    (5, 'CHK-1064BC'),
    (6, 'CHK-1070CE'),
    (7, 'CHK-1073HD'),
    (7, 'CHK-1075GH'),
    (7, 'CHK-1078DC'),
    (8, 'CHK-1085JG'),
    (8, 'CHK-1091GD'),
    (9, 'CHK-1097FB'),
    (9, 'CHK-1103AF'),
    (10, 'CHK-1112HH'),
    (11, 'CHK-1113GF'),
    (12, 'CHK-1122KE'),
    (12, 'CHK-1131BB'),
    (12, 'CHK-1135BB'),
    (13, 'CHK-1140EA'),
    (13, 'CHK-1143EC'),
    (14, 'CHK-1150EG'),
    (14, 'CHK-1153JJ'),
    (14, 'CHK-1161FB'),
    (15, 'CHK-1166AC'),
    (16, 'CHK-1173BE'),
    (16, 'CHK-1174BE'),
    (16, 'CHK-1176KD'),
    (17, 'CHK-1178EB'),
    (17, 'CHK-1186AF'),
    (18, 'CHK-1195GE'),
    (19, 'CHK-1198AJ'),
    (19, 'CHK-1202BC'),
    (20, 'CHK-1207AC'),
    (20, 'CHK-1211EE'),
    (20, 'CHK-1220DE'),
    (21, 'CHK-1228JC'),
    (22, 'CHK-1233FA'),
    (22, 'CHK-1238AA'),
    (23, 'CHK-1239JJ'),
    (23, 'CHK-1243JH'),
    (23, 'CHK-1247HB'),
    (24, 'CHK-1254HJ'),
    (25, 'CHK-1261JE'),
    (26, 'CHK-1265DF'),
    (26, 'CHK-1269CG'),
    (27, 'CHK-1275AC'),
    (27, 'CHK-1276BE'),
    (28, 'CHK-1283CA'),
    (28, 'CHK-1285GJ'),
    (28, 'CHK-1290KD'),
    (29, 'CHK-1295AH'),
    (30, 'CHK-1298CE'),
    (30, 'CHK-1306AE'),
    (31, 'CHK-1312FJ'),
    (31, 'CHK-1318DA'),
    (32, 'CHK-1323DF'),
    (33, 'CHK-1326AF'),
    (34, 'CHK-1333BH'),
    (34, 'CHK-1338JD'),
    (35, 'CHK-1342JA'),
    (36, 'CHK-1344EB'),
    (37, 'CHK-1347GK'),
    (37, 'CHK-1348GA'),
    (38, 'CHK-1353ED'),
    (38, 'CHK-1355KJ'),
    (39, 'CHK-1358KG'),
    (40, 'CHK-1364HC'),
    (41, 'CHK-1369KC'),
    (42, 'CHK-1370JG'),
    (43, 'CHK-1379CJ'),
    (44, 'CHK-1388KA'),
    (44, 'CHK-1392BA'),
    (45, 'CHK-1393CF'),
    (46, 'CHK-1395GH'),
    (47, 'CHK-1404AA'),
    (47, 'CHK-1413DH'),
    (48, 'CHK-1418AH'),
    (48, 'CHK-1420JJ'),
    (48, 'CHK-1422JB'),
    (49, 'CHK-1430EB'),
    (49, 'CHK-1435DD'),
    (49, 'CHK-1439HH');

INSERT INTO reviews (deal_id, user_id, rating, comment, created_at) VALUES
    (1, 2, 3, 'Nice, but it was crowded on the weekend.', now() - interval '20 days'),
    (1, 5, 5, 'Staff were friendly, everything was clean.', now() - interval '85 days'),
    (1, 4, 4, 'Not bad, expected a little more.', now() - interval '146 days'),
    (2, 2, 3, 'Booking was easy and the coupon worked without problems.', now() - interval '69 days'),
    (2, 5, 5, 'Good value for the price.', now() - interval '56 days'),
    (3, 5, 5, 'Booking was easy and the coupon worked without problems.', now() - interval '31 days'),
    (3, 4, 5, 'Nice, but it was crowded on the weekend.', now() - interval '80 days'),
    (3, 6, 3, 'Booking was easy and the coupon worked without problems.', now() - interval '5 days'),
    (3, 3, 4, 'Booking was easy and the coupon worked without problems.', now() - interval '20 days'),
    (4, 5, 4, 'Good value for the price.', now() - interval '149 days'),
    (4, 4, 3, 'Staff were friendly, everything was clean.', now() - interval '135 days'),
    (4, 7, 4, 'Loved it, the kids were happy.', now() - interval '34 days'),
    (4, 2, 5, 'Not bad, expected a little more.', now() - interval '29 days'),
    (5, 4, 5, 'Great place, would come again!', now() - interval '41 days'),
    (5, 3, 3, 'Booking was easy and the coupon worked without problems.', now() - interval '116 days'),
    (5, 5, 5, 'Not bad, expected a little more.', now() - interval '37 days'),
    (5, 6, 5, 'Loved it, the kids were happy.', now() - interval '97 days'),
    (6, 2, 4, 'Loved it, the kids were happy.', now() - interval '102 days'),
    (6, 4, 3, 'Nice, but it was crowded on the weekend.', now() - interval '4 days'),
    (6, 7, 5, 'Not bad, expected a little more.', now() - interval '65 days'),
    (7, 2, 5, 'Good value for the price.', now() - interval '93 days'),
    (7, 5, 5, 'Not bad, expected a little more.', now() - interval '13 days'),
    (7, 6, 4, 'Good value for the price.', now() - interval '14 days'),
    (8, 4, 5, 'Loved it, the kids were happy.', now() - interval '49 days'),
    (8, 3, 4, 'Perfect for a day off.', now() - interval '8 days'),
    (8, 6, 5, 'Perfect for a day off.', now() - interval '142 days'),
    (8, 5, 5, 'Nice, but it was crowded on the weekend.', now() - interval '21 days'),
    (9, 7, 5, 'Staff were friendly, everything was clean.', now() - interval '74 days'),
    (9, 5, 5, 'Great place, would come again!', now() - interval '141 days'),
    (10, 3, 5, 'Loved it, the kids were happy.', now() - interval '73 days'),
    (10, 5, 4, 'Not bad, expected a little more.', now() - interval '67 days'),
    (11, 7, 5, 'Perfect for a day off.', now() - interval '31 days'),
    (11, 3, 4, 'Staff were friendly, everything was clean.', now() - interval '20 days'),
    (11, 4, 4, 'Booking was easy and the coupon worked without problems.', now() - interval '141 days'),
    (12, 5, 5, 'Perfect for a day off.', now() - interval '36 days'),
    (12, 4, 5, 'Nice, but it was crowded on the weekend.', now() - interval '63 days');

INSERT INTO favorites (user_id, deal_id) VALUES
    (2, 1),
    (2, 3),
    (2, 8),
    (3, 1),
    (3, 6),
    (4, 3),
    (5, 8),
    (6, 12),
    (7, 2);

INSERT INTO cart_items (user_id, deal_id, qty) VALUES (3, 4, 1), (3, 7, 2);

INSERT INTO messages (user_id, name, email, subject, message, created_at) VALUES
    (3, 'Aigerim Sadykova', 'aigerim@mail.kz', 'Coupon not accepted', 'The venue did not want to scan my code, what should I do?', now() - interval '3 days'),
    (NULL, 'Ruslan', 'ruslan@mail.kz', 'Partnership', 'We run a small climbing gym and would like to publish a deal on Choco.', now() - interval '9 days');
