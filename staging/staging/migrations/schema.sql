-- Tourism Booking System Database Schema
-- Created: 2025-11-11
-- This script creates all necessary tables for the tourism booking system

-- Drop existing tables if they exist (optional - comment out if you want to preserve data)
DROP TABLE IF EXISTS booking_items;
DROP TABLE IF EXISTS bookings;
DROP TABLE IF EXISTS tour_dates;
DROP TABLE IF EXISTS tours;
DROP TABLE IF EXISTS rental_cars;
DROP TABLE IF EXISTS places;
DROP TABLE IF EXISTS users;

-- Users Table
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tourist Places Table
CREATE TABLE places (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    short_desc VARCHAR(255),
    description TEXT,
    location VARCHAR(150),
    latitude DECIMAL(10, 8),
    longitude DECIMAL(11, 8),
    image_url VARCHAR(255),
    entry_fee DECIMAL(10, 2),
    best_season VARCHAR(100),
    category VARCHAR(50) DEFAULT 'historical',
    difficulty VARCHAR(20) DEFAULT 'easy',
    duration_hours INT DEFAULT 2,
    highlights TEXT,
    tips TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tours Table
CREATE TABLE tours (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    short_desc VARCHAR(255),
    description TEXT,
    duration_days INT,
    price DECIMAL(10, 2) NOT NULL,
    max_guests INT DEFAULT 50,
    image_url VARCHAR(255),
    itinerary TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tour Dates (Availability)
CREATE TABLE tour_dates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tour_id INT NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    available_seats INT DEFAULT 50,
    price DECIMAL(10, 2),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (tour_id) REFERENCES tours(id) ON DELETE CASCADE,
    UNIQUE KEY unique_tour_date (tour_id, start_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Rental Cars Table
CREATE TABLE rental_cars (
    id INT AUTO_INCREMENT PRIMARY KEY,
    model VARCHAR(100) NOT NULL,
    brand VARCHAR(100) NOT NULL,
    plate_number VARCHAR(20) UNIQUE NOT NULL,
    seats INT DEFAULT 5,
    daily_rate DECIMAL(10, 2) NOT NULL,
    availability_status ENUM('available', 'rented', 'maintenance') DEFAULT 'available',
    image_url VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bookings Table
CREATE TABLE bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    booking_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    booking_type ENUM('tour', 'car_rental') NOT NULL,
    total_amount DECIMAL(10, 2) NOT NULL,
    status ENUM('pending', 'confirmed', 'cancelled', 'completed') DEFAULT 'pending',
    payment_method VARCHAR(50),
    payment_status ENUM('unpaid', 'paid', 'refunded') DEFAULT 'unpaid',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Booking Items (details for each booking)
CREATE TABLE booking_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    booking_id INT NOT NULL,
    item_type ENUM('tour', 'car', 'place') NOT NULL,
    item_id INT NOT NULL,
    item_name VARCHAR(150) NOT NULL,
    quantity INT DEFAULT 1,
    unit_price DECIMAL(10, 2) NOT NULL,
    subtotal DECIMAL(10, 2) NOT NULL,
    start_date DATE,
    end_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sample Data: Users
INSERT INTO users (name, email, password, phone, address) VALUES
('John Doe', 'john@example.com', '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcg7b3XeKeUxWDeS86xNqrjlqG2', '555-0001', '123 Main St'),
('Jane Smith', 'jane@example.com', '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcg7b3XeKeUxWDeS86xNqrjlqG2', '555-0002', '456 Oak Ave'),
('Admin User', 'admin@example.com', '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcg7b3XeKeUxWDeS86xNqrjlqG2', '555-0003', '789 Pine Ln');

-- Sample Data: Places (40 Popular Indian Destinations)
INSERT INTO places (name, short_desc, description, location, latitude, longitude, entry_fee, best_season, category, difficulty, duration_hours, highlights, tips) VALUES
('Taj Mahal', 'Icon of eternal love', 'The Taj Mahal is an ivory-white marble mausoleum on the south bank of the Yamuna river in Agra, India. It was commissioned in 1632 by the Mughal emperor Shah Jahan to house the tomb of his favorite wife, Mumtaz Mahal.', 'Agra, Uttar Pradesh, India', 27.1751, 78.0421, 2500.00, 'October-March', 'historical', 'easy', 2, 'Ivory-white marble, Mughal architecture, Symmetrical gardens, Reflection in Yamuna River', 'Visit early morning for best light. Buy tickets online to avoid queues. Remove shoes before entering.'),
('Golden Temple', 'Sacred Sikh shrine', 'The Golden Temple is a gurdwara located in Amritsar, Punjab, India. It is the holiest shrine in Sikhism and is also known as Harmandir Sahib.', 'Amritsar, Punjab, India', 31.6200, 74.8765, 0.00, 'October-March', 'religious', 'easy', 3, 'Golden dome, Holy pool, Free community kitchen, Sikh architecture', 'Cover your head with a scarf. Remove shoes. Free langar (community meal) available.'),
('Gateway of India', 'Historic monument', 'The Gateway of India is an arch-monument built in the early 20th century in the city of Mumbai. It was erected to commemorate the landing of King George V and Queen Mary.', 'Mumbai, Maharashtra, India', 18.9220, 72.8347, 0.00, 'November-February', 'historical', 'easy', 1, 'Gothic architecture, Arabian Sea views, Elephanta Caves ferry point', 'Great spot for sunset photos. Nearby street food is excellent.'),
('Red Fort', 'Mughal architecture marvel', 'The Red Fort is a historic fort in Old Delhi, Delhi in India that served as the main residence of the Mughal Emperors for nearly 200 years.', 'Delhi, India', 28.6562, 77.2410, 35.00, 'October-March', 'historical', 'easy', 3, 'Red sandstone walls, Mughal gardens, Diwan-i-Aam, Pearl Mosque', 'Audio guide recommended. Evening light show in Hindi/English.'),
('Mysore Palace', 'Royal residence', 'Mysore Palace is a historical palace and a royal residence at Mysore in the Indian State of Karnataka. It is the official residence of the Wadiyar dynasty.', 'Mysore, Karnataka, India', 12.3051, 76.6551, 40.00, 'October-March', 'historical', 'easy', 2, 'Indo-Saracenic architecture, Durbar Hall, Illuminated evenings', 'Evening illumination is spectacular. Guided tours available.'),
('Hawa Mahal', 'Palace of Winds', 'Hawa Mahal is a palace in Jaipur, India, so named because it was essentially a high screen wall built so that the women of the royal household could observe street festivals.', 'Jaipur, Rajasthan, India', 26.9239, 75.8267, 10.00, 'October-March', 'historical', 'easy', 1, 'Pink sandstone, 953 windows, Lattice work, Rajput architecture', 'Best viewed from outside. Photography allowed in courtyard.'),
('Victoria Memorial', 'White marble monument', 'The Victoria Memorial is a large marble building in Kolkata, West Bengal, India, which was built between 1906 and 1921. It is dedicated to the memory of Queen Victoria.', 'Kolkata, West Bengal, India', 22.5448, 88.3426, 30.00, 'October-March', 'historical', 'easy', 2, 'White marble, British architecture, Art galleries, Gardens', 'Audio guide available. Beautiful gardens for picnics.'),
('Charminar', 'Historic mosque', 'The Charminar is a monument and mosque located in Hyderabad, Telangana, India. The structure was built in 1591 AD and is listed as an archaeological and architectural treasure.', 'Hyderabad, Telangana, India', 17.3616, 78.4747, 5.00, 'October-March', 'historical', 'easy', 1, 'Four minarets, Indo-Islamic architecture, Char Kaman market nearby', 'Climb to top for city views. Nearby Laad Bazaar for bangles.'),
('Qutub Minar', 'Tallest brick minaret', 'Qutub Minar is a minaret and "victory tower" that forms part of the Qutb complex in Delhi. It is a UNESCO World Heritage Site and the tallest brick minaret in the world.', 'Delhi, India', 28.5244, 77.1855, 25.00, 'October-March', 'historical', 'easy', 2, '73m height, Intricate carvings, Quwwat-ul-Islam Mosque, Iron Pillar', 'Climbing allowed. Evening light show. Avoid weekends for crowds.'),
('Sanchi Stupa', 'Buddhist monument', 'The Great Stupa at Sanchi is the oldest stone structure in India and was originally commissioned by Emperor Ashoka. It is a UNESCO World Heritage Site.', 'Sanchi, Madhya Pradesh, India', 23.4791, 77.7398, 10.00, 'October-March', 'religious', 'easy', 2, 'Ashoka pillars, Buddhist carvings, Ancient stupa, Peace Pagoda', 'Peaceful atmosphere. Good for history enthusiasts. Small museum on site.'),
('Konark Sun Temple', 'Sun temple', 'Konark Sun Temple is a 13th-century CE sun temple at Konark about 35 kilometres northeast of Puri on the coastline of Odisha. It is a UNESCO World Heritage Site.', 'Konark, Odisha, India', 19.8876, 86.0945, 30.00, 'October-March', 'religious', 'easy', 2, 'Kalinga architecture, Sun god chariot, Intricate carvings, Beach location', 'Sunset views spectacular. Detailed carvings on wheels. Nearby Chandrabhaga beach.'),
('Ajanta Caves', 'Rock-cut Buddhist caves', 'The Ajanta Caves are 30 rock-cut Buddhist cave monuments dating from the 2nd century BCE to about 480 CE. They are UNESCO World Heritage Sites.', 'Ajanta, Maharashtra, India', 20.5519, 75.7033, 25.00, 'October-March', 'religious', 'moderate', 4, 'Buddhist paintings, Cave architecture, Ancient art, Waghora River', 'Guided tours recommended. Cave 1 has best paintings. Carry water and snacks.'),
('Ellora Caves', 'Rock-cut temples', 'Ellora Caves are a UNESCO World Heritage Site located in the Aurangabad district of Maharashtra, India. There are 34 caves including Hindu, Buddhist and Jain temples.', 'Ellora, Maharashtra, India', 20.0269, 75.1779, 30.00, 'October-March', 'religious', 'moderate', 3, 'Kailasa Temple, Cave architecture, Three religions, Rock-cut art', 'Kailasa Temple (Cave 16) is masterpiece. Start early. Good walking shoes needed.'),
('Khajuraho Temples', 'Erotic sculptures', 'The Khajuraho Group of Monuments are a group of Hindu and Jain temples in Madhya Pradesh, India. Famous for their erotic sculptures and architectural beauty.', 'Khajuraho, Madhya Pradesh, India', 24.8318, 79.9199, 40.00, 'October-March', 'religious', 'easy', 3, 'Erotic sculptures, Chandela architecture, Temple complex, Light show', 'Evening light show spectacular. Western Group most famous. Respect local customs.'),
('Mahabalipuram', 'Pallava architecture', 'Mahabalipuram, also known as Mamallapuram, is a town in Chengalpattu district in the southeastern Indian state of Tamil Nadu. Famous for its rock-cut temples.', 'Mahabalipuram, Tamil Nadu, India', 12.6269, 80.1928, 30.00, 'November-February', 'historical', 'easy', 4, 'Shore Temple, Five Rathas, Arjuna\'s Penance, Beach town', 'Shore Temple best at sunrise. Five Rathas unique. Good seafood restaurants.'),
('Hampi', 'Vijayanagara ruins', 'Hampi is a UNESCO World Heritage Site located in east-central Karnataka, India. It was the capital of the Vijayanagara Empire in the 14th century.', 'Hampi, Karnataka, India', 15.3350, 76.4600, 30.00, 'October-March', 'historical', 'moderate', 6, 'Vijayanagara ruins, Virupaksha Temple, Stone chariot, Tungabhadra River', 'Rent bicycle or auto. Start early. Carry water. Vittala Temple must-see.'),
('Fatehpur Sikri', 'Mughal city', 'Fatehpur Sikri is a town in the Agra District of Uttar Pradesh, India. It was founded in 1571 by Mughal Emperor Akbar and served as the capital of the Mughal Empire.', 'Fatehpur Sikri, Uttar Pradesh, India', 27.0945, 77.6679, 20.00, 'October-March', 'historical', 'easy', 3, 'Red sandstone city, Mughal architecture, Buland Darwaza, Jodha Bai Palace', 'Ghost city atmosphere. Buland Darwaza impressive. Good for Mughal history.'),
('Amer Fort', 'Rajput architecture', 'Amer Fort is a fort located in Amer, Rajasthan, India. Amer is a town with an area of 4 square kilometres. It is known for its artistic Hindu style elements.', 'Jaipur, Rajasthan, India', 26.9855, 75.8513, 25.00, 'October-March', 'historical', 'moderate', 3, 'Elephant ride, Sheesh Mahal, Mughal gardens, City views', 'Elephant ride to fort entrance. Sheesh Mahal mirror palace. Sunset views.'),
('Jaisalmer Fort', 'Golden fort', 'Jaisalmer Fort is situated in the city of Jaisalmer, in the Indian state of Rajasthan. It is one of the largest fully preserved fortified cities in the world.', 'Jaisalmer, Rajasthan, India', 26.9124, 70.9083, 50.00, 'October-March', 'historical', 'easy', 2, 'Golden sandstone, Living fort, Havelis, Desert views', 'Evening light makes it golden. Jain temples inside. Camel safaris nearby.'),
('Chittorgarh Fort', 'Largest fort in India', 'Chittorgarh Fort is one of the largest forts in India. It is a UNESCO World Heritage Site. The fort was the capital of Mewar and is famous for the sacrifices of its people.', 'Chittorgarh, Rajasthan, India', 24.8877, 74.6269, 20.00, 'October-March', 'historical', 'moderate', 4, 'Vijay Stambh, Kirti Stambh, Palaces, Victory Tower', 'Largest fort in India. Vijay Stambh victory tower. Historical significance.'),
('Kumbhalgarh Fort', 'Walled wonder', 'Kumbhalgarh Fort is a Mewar fortress in the Rajsamand District of Rajasthan state in western India. It is the second largest wall after the Great Wall of China.', 'Kumbhalgarh, Rajasthan, India', 25.1477, 73.5820, 15.00, 'October-March', 'historical', 'moderate', 3, 'Snake-like walls, Temples, Palaces, Wildlife', 'Second longest wall after China. Badal Mahal palace. Wildlife sanctuary.'),
('Ranthambore Fort', 'Tiger reserve', 'Ranthambore Fort lies within the Ranthambore National Park, near the town of Sawai Madhopur in Rajasthan. It is a UNESCO World Heritage Site and famous for tigers.', 'Ranthambore, Rajasthan, India', 26.0173, 76.5026, 50.00, 'October-March', 'wildlife', 'easy', 4, 'Tiger sightings, Ancient fort, Lakes, Bird watching', 'Best for wildlife. Jeep safaris. Stay in forest lodges. Early morning safaris.'),
('City Palace Udaipur', 'Royal palace', 'City Palace, Udaipur is a palace complex situated in the city of Udaipur in the Indian state of Rajasthan. It was built over a period of nearly 400 years.', 'Udaipur, Rajasthan, India', 24.5787, 73.6833, 30.00, 'October-March', 'historical', 'easy', 2, 'Mewar architecture, Crystal Gallery, City views, Pichola Lake', 'Beautiful lake views. Crystal Gallery unique. Boat rides on Pichola Lake.'),
('Lake Palace', 'Floating palace', 'Lake Palace is a former summer palace of the royal family of Mewar, now turned into a luxury hotel. It is located on Pichola Lake in Udaipur.', 'Udaipur, Rajasthan, India', 24.5758, 73.6805, 300.00, 'October-March', 'historical', 'easy', 1, 'Floating palace, Luxury hotel, Lake Pichola, Royal heritage', 'Boat access only. External views free. Luxury experience. Sunset views.'),
('Jodhpur Fort', 'Mehrangarh Fort', 'Mehrangarh Fort covers an area of 5 km² on a hilltop, and is the second largest fort in Rajasthan. It is one of the largest forts in India.', 'Jodhpur, Rajasthan, India', 26.2978, 73.0183, 40.00, 'October-March', 'historical', 'moderate', 3, 'Blue City views, Palaces, Museum, Cannons', 'Blue City views spectacular. Museum with royal artifacts. Sound and Light show.'),
('Junagarh Fort', 'Bikaner fort', 'Junagarh Fort is a fort in the city of Bikaner, Rajasthan, India. It was built in 1593 AD by Raja Rai Singh, the sixth ruler of Bikaner.', 'Bikaner, Rajasthan, India', 28.0229, 73.3150, 25.00, 'October-March', 'historical', 'easy', 2, 'Rajasthani architecture, Durbar Hall, Anup Mahal, Prachina Museum', 'Well preserved. Beautiful architecture. Prachina Museum excellent.'),
('Lal Quila', 'Red Fort Delhi', 'The Red Fort is a historic fort in Old Delhi, Delhi in India that served as the main residence of the Mughal Emperors. It is a UNESCO World Heritage Site.', 'Delhi, India', 28.6562, 77.2410, 35.00, 'October-March', 'historical', 'easy', 3, 'Mughal architecture, Diwan-i-Aam, Pearl Mosque, Red sandstone', 'Evening light show. Audio guide. Main gate impressive. Mughal history.'),
('India Gate', 'War memorial', 'The India Gate is a war memorial located astride the Rajpath, on the eastern edge of the "ceremonial axis" of New Delhi. It commemorates 84,000 soldiers.', 'Delhi, India', 28.6129, 77.2295, 0.00, 'October-March', 'historical', 'easy', 1, 'War memorial, Eternal flame, Rajpath, Lutyens Delhi', 'Evening illumination. Nearby Rashtrapati Bhavan. Good for walks.'),
('Rashtrapati Bhavan', 'Presidential residence', 'Rashtrapati Bhavan is the official residence of the President of India, located in New Delhi. It was formerly known as Viceroy House.', 'Delhi, India', 28.6143, 77.1994, 0.00, 'October-March', 'historical', 'easy', 1, 'Presidential Palace, Mughal Gardens, Durbar Hall, Colonial architecture', 'Guided tours available. Mughal Gardens beautiful. Security checks.'),
('Lotus Temple', 'Bahai temple', 'The Lotus Temple, located in Delhi, India, is a Baháʼí House of Worship completed in 1986. It is shaped like a lotus flower.', 'Delhi, India', 28.5535, 77.2588, 0.00, 'October-March', 'religious', 'easy', 1, 'Lotus shape, Bahai faith, Peaceful atmosphere, Nine pools', 'No shoes inside. Peaceful meditation. Surrounded by gardens. Free entry.'),
('Akshardham Temple', 'Modern temple', 'Akshardham Temple is a Hindu temple complex in Delhi, India. It is made of sandstone and marble and showcases traditional Indian culture.', 'Delhi, India', 28.6127, 77.2773, 0.00, 'October-March', 'religious', 'easy', 3, 'Modern architecture, Cultural shows, Boat ride, Exhibitions', 'Evening light show. Cultural performances. Boat ride on spirituality. Free entry.'),
('Humayun Tomb', 'Mughal tomb', 'Humayun\'s tomb is the tomb of the Mughal Emperor Humayun in Delhi, India. It was commissioned by Humayun\'s wife and is a UNESCO World Heritage Site.', 'Delhi, India', 28.5933, 77.2507, 30.00, 'October-March', 'historical', 'easy', 2, 'Mughal architecture, Charbagh garden, Red sandstone, Prototype Taj Mahal', 'Peaceful gardens. Prototype for Taj Mahal. Audio guide available. Evening visits nice.'),
('Safdarjung Tomb', 'Garden tomb', 'Safdarjung\'s Tomb is a sandstone and marble mausoleum in Delhi, India. It was built in 1754 and is the last monumental tomb of the Mughal era.', 'Delhi, India', 28.5886, 77.2104, 15.00, 'October-March', 'historical', 'easy', 1, 'Mughal tomb, Garden complex, Last Mughal monument, Evening light', 'Last great Mughal tomb. Beautiful gardens. Evening light enhances beauty.'),
('Purana Qila', 'Old fort', 'Purana Qila is one of the oldest forts in Delhi, India. It was built by the Afghan king Sher Shah Suri and later expanded by Mughal Emperor Humayun.', 'Delhi, India', 28.6096, 77.2437, 5.00, 'October-March', 'historical', 'easy', 2, 'Ancient fort, Mughal additions, Sher Mandal, Qila-i-Kuhna Masjid', 'Oldest fort in Delhi. Evening light show. Near India Gate. Historical layers.'),
('Jantar Mantar', 'Astronomical observatory', 'Jantar Mantar is an astronomical observatory built by Maharaja Jai Singh II at his then new capital of Jaipur. It consists of 19 architectural astronomical instruments.', 'Jaipur, Rajasthan, India', 26.9248, 75.8245, 15.00, 'October-March', 'historical', 'easy', 1, 'Astronomical instruments, Scientific marvel, UNESCO site, Ancient technology', 'Largest stone sundial. Working instruments. Good for science enthusiasts.'),
('Birla Temple', 'White marble temple', 'Birla Temple, Jaipur is a Hindu temple built by the Birla family in Jaipur, Rajasthan. It is made of white marble and is dedicated to Lord Vishnu.', 'Jaipur, Rajasthan, India', 26.8932, 75.8150, 0.00, 'October-March', 'religious', 'easy', 1, 'White marble, Modern temple, Peaceful atmosphere, City views', 'Beautiful white marble. Peaceful atmosphere. Good city views from temple.'),
('Nahargarh Fort', 'Tiger fort', 'Nahargarh Fort stands on the edge of the Aravalli Hills, overlooking the city of Jaipur in Rajasthan, India. It was built in 1734 and extends over Nahargarh hill.', 'Jaipur, Rajasthan, India', 26.9383, 75.8156, 20.00, 'October-March', 'historical', 'easy', 2, 'City views, Madhavendra Palace, Hills, Aravalli range', 'Best sunset views of Jaipur. Madhavendra Palace beautiful. Light show in evening.'),
('Jaigarh Fort', 'Victory fort', 'Jaigarh Fort is situated on the promontory called the Cheel ka Teela of the Aravalli range. It was built by Sawai Jai Singh II in 1726 to protect Amber Fort.', 'Jaipur, Rajasthan, India', 26.9850, 75.8450, 35.00, 'October-March', 'historical', 'moderate', 2, 'Victory Fort, Largest cannon, Watch towers, Armory', 'Houses Jaivan cannon. Watch towers. Connected to Amber Fort. Good views.'),
('Albert Hall Museum', 'Victoria era museum', 'The Albert Hall Museum is a museum in Jaipur, Rajasthan, India. It was opened in 1887 and is the oldest museum in Rajasthan.', 'Jaipur, Rajasthan, India', 26.9124, 75.7873, 20.00, 'October-March', 'museum', 'easy', 2, 'Victorian architecture, Artifacts, Sculptures, Historic collection', 'Oldest museum in Rajasthan. Beautiful architecture. Good collection of artifacts.'),
('Salar Jung Museum', 'Largest museum in India', 'The Salar Jung Museum is an art museum located at Darushifa, on the southern bank of the Musi River in Hyderabad. It has the largest collection of antiques in India.', 'Hyderabad, Telangana, India', 17.3713, 78.4804, 20.00, 'October-March', 'museum', 'easy', 3, 'Largest antique collection, Artifacts, Manuscripts, Worldwide items', 'Largest one-man collection. Audio guide recommended. Take time to explore.'),
('Golconda Fort', 'Diamond fortress', 'Golconda Fort, also known as Golkonda, is a fortified citadel and an early capital city of the Qutb Shahi dynasty. It is famous for its acoustic system.', 'Hyderabad, Telangana, India', 17.3833, 78.4011, 25.00, 'October-March', 'historical', 'moderate', 3, 'Acoustic system, Fort walls, Palaces, Light show', 'Test the acoustics. Evening light show. Long walk to top. Historical fort.'),
('Falaknuma Palace', 'Nizam palace', 'Falaknuma Palace is a palace in Hyderabad, Telangana, India. It originally belonged to the Paigah family and is now a luxury hotel.', 'Hyderabad, Telangana, India', 17.3314, 78.4667, 50.00, 'October-March', 'historical', 'easy', 2, 'Nizam palace, Luxury hotel, Jade collection, Dining', 'Luxury palace hotel. Famous for dining. Jade collection. External views possible.'),
('Chowmahalla Palace', 'Nizam residence', 'Chowmahalla Palace is a palace of the Nizams of Hyderabad state. It was the seat of the Asaf Jahi dynasty and is a masterpiece of Mughal architecture.', 'Hyderabad, Telangana, India', 17.3578, 78.4717, 40.00, 'October-March', 'historical', 'easy', 2, 'Mughal architecture, Royal residence, Durbar Hall, Khilwat Mubarak', 'Royal residence of Nizams. Beautiful architecture. Durbar Hall impressive. Guided tours.');

-- Sample Data: Tours
INSERT INTO tours (title, short_desc, description, duration_days, price, max_guests, itinerary) VALUES
('Paris City Tour', 'Explore the beauty of Paris', 'A 5-day guided tour of Paris including Louvre, Notre-Dame, and the Eiffel Tower.', 5, 1200.00, 30, 'Day 1: Arrival | Day 2: Louvre | Day 3: Notre-Dame | Day 4: Eiffel Tower | Day 5: Departure'),
('New York Explorer', 'Discover the city that never sleeps', 'A 4-day tour of NYC covering Times Square, Central Park, Statue of Liberty, and Broadway.', 4, 950.00, 25, 'Day 1: Arrival | Day 2: Times Square & Broadway | Day 3: Central Park | Day 4: Statue of Liberty'),
('China Heritage Tour', 'Journey through history', 'An 8-day tour featuring the Great Wall, Forbidden City, and traditional Chinese culture.', 8, 2500.00, 20, 'Day 1-2: Beijing | Day 3-4: Great Wall | Day 5-8: Cultural experiences'),
('Brazil Adventure', 'Experience South American beauty', 'A 6-day tour of Rio de Janeiro including Christ the Redeemer, Copacabana, and Sugarloaf Mountain.', 6, 1800.00, 35, 'Day 1-2: Rio City | Day 3: Christ the Redeemer | Day 4: Copacabana | Day 5-6: Sugarloaf & Relaxation');

-- Sample Data: Tour Dates (Availability)
INSERT INTO tour_dates (tour_id, start_date, end_date, available_seats, price) VALUES
(1, '2025-12-01', '2025-12-05', 30, 1200.00),
(1, '2026-01-15', '2026-01-19', 25, 1200.00),
(2, '2025-12-10', '2025-12-13', 25, 950.00),
(2, '2026-01-20', '2026-01-23', 20, 950.00),
(3, '2025-11-20', '2025-11-27', 20, 2500.00),
(3, '2026-02-01', '2026-02-08', 18, 2500.00),
(4, '2025-12-15', '2025-12-20', 35, 1800.00),
(4, '2026-01-10', '2026-01-15', 32, 1800.00);

-- Sample Data: Rental Cars
INSERT INTO rental_cars (model, brand, plate_number, seats, daily_rate, availability_status) VALUES
('Civic', 'Honda', 'NYC-001', 5, 60.00, 'available'),
('Corolla', 'Toyota', 'NYC-002', 5, 55.00, 'available'),
('Accord', 'Honda', 'NYC-003', 5, 70.00, 'rented'),
('Highlander', 'Toyota', 'NYC-004', 7, 90.00, 'available'),
('Mustang', 'Ford', 'NYC-005', 5, 100.00, 'maintenance'),
('Camry', 'Toyota', 'NYC-006', 5, 65.00, 'available');

-- Sample Data: Bookings
INSERT INTO bookings (user_id, booking_type, total_amount, status, payment_method, payment_status) VALUES
(1, 'tour', 1200.00, 'confirmed', 'credit_card', 'paid'),
(2, 'car_rental', 180.00, 'pending', 'debit_card', 'unpaid'),
(1, 'tour', 950.00, 'completed', 'credit_card', 'paid');

-- Sample Data: Booking Items
INSERT INTO booking_items (booking_id, item_type, item_id, item_name, quantity, unit_price, subtotal, start_date, end_date) VALUES
(1, 'tour', 1, 'Paris City Tour', 2, 1200.00, 2400.00, '2025-12-01', '2025-12-05'),
(2, 'car', 1, 'Honda Civic', 3, 60.00, 180.00, '2025-12-10', '2025-12-12'),
(3, 'tour', 2, 'New York Explorer', 1, 950.00, 950.00, '2025-12-10', '2025-12-13');

-- Create indexes for better query performance
CREATE INDEX idx_user_email ON users(email);
CREATE INDEX idx_booking_user ON bookings(user_id);
CREATE INDEX idx_booking_status ON bookings(status);
CREATE INDEX idx_tour_dates_tour ON tour_dates(tour_id);
CREATE INDEX idx_booking_items_booking ON booking_items(booking_id);
CREATE INDEX idx_places_location ON places(location);

-- Display confirmation
SELECT 'Database schema created successfully!' AS status;
