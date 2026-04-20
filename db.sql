-- TASK 1: Database Setup (Primary Keys, Foreign Keys, Appropriate Data Types)
-- Create Database
CREATE DATABASE IF NOT EXISTS foodfusion_db;
USE foodfusion_db;

-- Users Table
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL, -- For secure password encryption (Task 2)
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Login Attempts Table (For Task 2: 3 failed attempts & 3-minute lockout)
CREATE TABLE login_attempts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(100) NOT NULL,
    attempt_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Recipes Table
CREATE TABLE recipes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(150) NOT NULL,
    description TEXT NOT NULL,
    category VARCHAR(50) NOT NULL, -- e.g., 'Italian', 'Vegan'
    difficulty ENUM('Easy', 'Medium', 'Hard') NOT NULL,
    image_url VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Social Features: Likes
CREATE TABLE recipe_likes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    recipe_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_like (user_id, recipe_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (recipe_id) REFERENCES recipes(id) ON DELETE CASCADE
);

-- Social Features: Comments
CREATE TABLE comments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    recipe_id INT NOT NULL,
    comment_text TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (recipe_id) REFERENCES recipes(id) ON DELETE CASCADE
);

-- Social Features: Wishlists
CREATE TABLE wishlists (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    recipe_id INT NOT NULL,
    added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_wishlist (user_id, recipe_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (recipe_id) REFERENCES recipes(id) ON DELETE CASCADE
);

-- Contact Us Table
CREATE TABLE contact_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    message TEXT NOT NULL,
    submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create Culinary Resources Table
CREATE TABLE IF NOT EXISTS culinary_resources (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    type ENUM('Recipe Card', 'Tutorial', 'Video') NOT NULL,
    description TEXT NOT NULL,
    file_url VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
-- 1. Add an image column to make the UI look beautiful and modern
ALTER TABLE culinary_resources ADD COLUMN image_url VARCHAR(255) DEFAULT NULL;

-- 2. Clear old test data (optional, but recommended for a clean slate)
TRUNCATE TABLE culinary_resources;

-- 3. Insert real-world, high-quality mock data
INSERT INTO culinary_resources (title, type, description, file_url, image_url) VALUES 
('Mastering Knife Skills: The Complete Guide', 'Video', 'Learn the fundamental knife cuts: julienne, brunoise, dice, and chiffonade with Master Chef Elena Rossi.', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'https://images.unsplash.com/photo-1593483316242-efb5420596ca?ixlib=rb-1.2.1&auto=format&fit=crop&w=800&q=80'),
('The 5 French Mother Sauces', 'Tutorial', 'A comprehensive PDF tutorial breaking down Béchamel, Velouté, Espagnole, Sauce Tomate, and Hollandaise.', '#download_mother_sauces', 'https://images.unsplash.com/photo-1547592180-85f173990554?ixlib=rb-1.2.1&auto=format&fit=crop&w=800&q=80'),
('Vegan Substitutes Cheat Sheet', 'Recipe Card', 'Quick conversions and substitutes for vegan baking, including flax eggs, aquafaba, and dairy-free butters.', '#download_vegan_sheet', 'https://images.unsplash.com/photo-1512621776951-a57141f2eefd?ixlib=rb-1.2.1&auto=format&fit=crop&w=800&q=80'),
('Sourdough Starter Masterclass', 'Video', 'Step-by-step video instructions to cultivate, feed, and maintain your own wild yeast sourdough starter at home.', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'https://images.unsplash.com/photo-1509440159596-0249088772ff?ixlib=rb-1.2.1&auto=format&fit=crop&w=800&q=80'),
('Perfect Pasta Dough Ratio', 'Recipe Card', 'The golden ratio for handmade pasta dough. Print this quick-reference card and keep it on your fridge.', '#download_pasta_ratio', 'https://images.unsplash.com/photo-1551183053-bf91a1d81141?ixlib=rb-1.2.1&auto=format&fit=crop&w=800&q=80'),
('Cast Iron Care & Maintenance', 'Tutorial', 'Learn how to properly season, clean, and store your cast iron skillets so they last for generations.', '#download_cast_iron', 'https://images.unsplash.com/photo-1588275658145-212bc2070fc7?ixlib=rb-1.2.1&auto=format&fit=crop&w=800&q=80');
-- Insert sample data for Culinary Resources
INSERT INTO culinary_resources (title, type, description, file_url) VALUES 
('Mastering Knife Skills', 'Video', 'A comprehensive guide to proper chopping techniques.', '#download_video1'),
('Vegan Substitutes Cheat Sheet', 'Recipe Card', 'Quick conversions and substitutes for vegan baking.', '#download_pdf1'),
('Sauce Fundamentals', 'Tutorial', 'Learn the 5 mother sauces of French cuisine.', '#download_pdf2'),
('Sourdough Starter Guide', 'Recipe Card', 'Step-by-step instructions to cultivate your own starter.', '#download_pdf3');


-- Create Educational Resources Table (Renewable Energy Topics)
CREATE TABLE IF NOT EXISTS educational_resources (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    type ENUM('Document', 'Infographic', 'Video') NOT NULL,
    description TEXT NOT NULL,
    file_url VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

--- 1. Add an image column to make the UI look beautiful and modern
ALTER TABLE educational_resources ADD COLUMN  image_url VARCHAR(255) DEFAULT NULL;

-- 2. Clear old test data (optional, but recommended for a clean slate)
TRUNCATE TABLE educational_resources;

-- 3. Insert real-world, high-quality mock data for the Green Initiative
INSERT INTO educational_resources (title, type, description, file_url, image_url) VALUES 
('Zero-Waste Cooking Masterclass', 'Video', 'Discover how to utilize vegetable scraps, bones, and leftovers to create delicious stocks and meals, drastically reducing your kitchen waste.', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'https://images.unsplash.com/photo-1466692476877-6aede3fe4d4d?ixlib=rb-1.2.1&auto=format&fit=crop&w=800&q=80'),
('Composting 101: From Scraps to Soil', 'Document', 'A comprehensive PDF guide on starting your own home compost bin, understanding green vs. brown matter, and troubleshooting odors.', '#download_compost', 'https://images.unsplash.com/photo-1592416045617-6468da33604f?ixlib=rb-1.2.1&auto=format&fit=crop&w=800&q=80'),
('Sustainable Seafood Guide', 'Infographic', 'A quick-reference visual chart detailing which fish are safe to buy and which endangered species to avoid at the grocery store.', '#download_seafood', 'https://images.unsplash.com/photo-1615141982883-c7ad0e69fd62?ixlib=rb-1.2.1&auto=format&fit=crop&w=800&q=80'),
('Energy Efficient Kitchen Appliances', 'Infographic', 'Compare the energy consumption of slow cookers, air fryers, induction stoves, and traditional ovens to lower your carbon footprint.', '#download_appliances', 'https://images.unsplash.com/photo-1556911220-e15b29be8c8f?ixlib=rb-1.2.1&auto=format&fit=crop&w=800&q=80'),
('Urban Foraging & Herb Gardening', 'Video', 'Join our community manager on a tour of building a sustainable, high-yield indoor herb garden using upcycled materials.', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'https://images.unsplash.com/photo-1500388636175-9e67d2644a49?ixlib=rb-1.2.1&auto=format&fit=crop&w=800&q=80'),
('Understanding Food Miles & Local Sourcing', 'Document', 'An academic breakdown of the environmental impact of importing ingredients versus supporting local farmers markets.', '#download_food_miles', 'https://images.unsplash.com/photo-1488459716781-31db52582fe9?ixlib=rb-1.2.1&auto=format&fit=crop&w=800&q=80');

-- 1. Create the new Categories table
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE,
    icon VARCHAR(50) DEFAULT 'fa-utensils',
    theme_color VARCHAR(50) DEFAULT 'orange'
);

-- 2. Insert the dynamic categories with their icons and colors
INSERT IGNORE INTO categories (name, icon, theme_color) VALUES
('Italian', 'fa-pizza-slice', 'orange'),
('Asian', 'fa-bowl-rice', 'red'),
('Mexican', 'fa-pepper-hot', 'yellow'),
('Vegan', 'fa-leaf', 'green'),
('American', 'fa-burger', 'blue'),
('Dessert', 'fa-ice-cream', 'pink');

-- 3. Upgrade Recipes table to use a Foreign Key
ALTER TABLE recipes ADD COLUMN category_id INT DEFAULT NULL;

-- 4. Map existing string categories to the new IDs safely
UPDATE recipes r
JOIN categories c ON r.category = c.name
SET r.category_id = c.id;

-- 5. Add the Foreign Key constraint
ALTER TABLE recipes ADD CONSTRAINT fk_recipe_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL;
