-- ============================================
-- TOOL RENTAL WEBSITE DATABASE SCHEMA
-- ============================================
-- This file contains the complete database schema for the Tool Rental Website
-- Run this entire file in phpMyAdmin or MySQL command line to create the database
-- 
-- Instructions:
-- 1. Open phpMyAdmin (http://localhost/phpmyadmin)
-- 2. Click on "SQL" tab
-- 3. Copy and paste this entire file
-- 4. Click "Go" to execute
-- 
-- OR use MySQL command line:
-- mysql -u root -p < database.sql

-- ============================================
-- CREATE DATABASE (if it doesn't exist)
-- ============================================
CREATE DATABASE IF NOT EXISTS project;
USE project;

-- ============================================
-- DROP EXISTING TABLES (if recreating)
-- ============================================
-- Uncomment the following lines if you want to drop all tables first
-- (Use with caution - this will delete all data!)
/*
DROP TABLE IF EXISTS Leader_Board;
DROP TABLE IF EXISTS Texts_of_Text;
DROP TABLE IF EXISTS Text;
DROP TABLE IF EXISTS Comment_Texts;
DROP TABLE IF EXISTS Comments;
DROP TABLE IF EXISTS Renting;
DROP TABLE IF EXISTS Wishlist_Items;
DROP TABLE IF EXISTS Wishlist;
DROP TABLE IF EXISTS Cart_Items;
DROP TABLE IF EXISTS Profile_has_Cart;
DROP TABLE IF EXISTS Cart;
DROP TABLE IF EXISTS Item;
DROP TABLE IF EXISTS Rentee;
DROP TABLE IF EXISTS Renter;
DROP TABLE IF EXISTS Profile;
*/

-- ============================================
-- PROFILE TABLE
-- ============================================
-- Stores user account information and profile details
CREATE TABLE IF NOT EXISTS Profile (
    profile_ID INT PRIMARY KEY,
    name VARCHAR(100),
    phone VARCHAR(20),
    email VARCHAR(100) UNIQUE NOT NULL,
    gender VARCHAR(20),
    house VARCHAR(100),
    division VARCHAR(100),
    district VARCHAR(100),
    area VARCHAR(100),
    password VARCHAR(255) NOT NULL,
    profile_image VARCHAR(255) DEFAULT NULL
);

-- ============================================
-- RENTER TABLE
-- ============================================
-- Users who can rent out items (all users are added to this table)
CREATE TABLE IF NOT EXISTS Renter (
    profile_ID INT PRIMARY KEY,
    FOREIGN KEY (profile_ID) REFERENCES Profile(profile_ID) ON DELETE CASCADE
);

-- ============================================
-- RENTEE TABLE
-- ============================================
-- Users who can rent items (all users are added to this table)
CREATE TABLE IF NOT EXISTS Rentee (
    profile_ID INT PRIMARY KEY,
    FOREIGN KEY (profile_ID) REFERENCES Profile(profile_ID) ON DELETE CASCADE
);

-- ============================================
-- ITEM TABLE
-- ============================================
-- Items available for rent
CREATE TABLE IF NOT EXISTS Item (
    item_id INT PRIMARY KEY,
    price DECIMAL(10, 2) NOT NULL,  -- Price per hour in BDT
    category VARCHAR(50),
    name VARCHAR(100) NOT NULL,
    description TEXT,
    quantity INT NOT NULL DEFAULT 1,
    status VARCHAR(20) DEFAULT 'available',
    profile_ID INT NOT NULL,
    position INT,
    date_entered TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    image VARCHAR(255) DEFAULT NULL,
    FOREIGN KEY (profile_ID) REFERENCES Profile(profile_ID) ON DELETE CASCADE
);

-- ============================================
-- CART TABLE
-- ============================================
-- Shopping carts for users
CREATE TABLE IF NOT EXISTS Cart (
    cart_ID INT PRIMARY KEY
);

-- ============================================
-- PROFILE_HAS_CART TABLE
-- ============================================
-- Links user profiles to their shopping carts
CREATE TABLE IF NOT EXISTS Profile_has_Cart (
    profile_ID INT NOT NULL,
    cart_ID INT NOT NULL,
    PRIMARY KEY (profile_ID, cart_ID),
    FOREIGN KEY (profile_ID) REFERENCES Profile(profile_ID) ON DELETE CASCADE,
    FOREIGN KEY (cart_ID) REFERENCES Cart(cart_ID) ON DELETE CASCADE
);

-- ============================================
-- CART_ITEMS TABLE
-- ============================================
-- Items in the shopping cart
CREATE TABLE IF NOT EXISTS Cart_Items (
    cart_ID INT NOT NULL,
    item_name VARCHAR(100) NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    PRIMARY KEY (cart_ID, item_name),
    FOREIGN KEY (cart_ID) REFERENCES Cart(cart_ID) ON DELETE CASCADE
);

-- ============================================
-- WISHLIST TABLE
-- ============================================
-- User wishlists
CREATE TABLE IF NOT EXISTS Wishlist (
    wishlist_ID INT PRIMARY KEY,
    profile_ID INT NOT NULL,
    FOREIGN KEY (profile_ID) REFERENCES Profile(profile_ID) ON DELETE CASCADE
);

-- ============================================
-- WISHLIST_ITEMS TABLE
-- ============================================
-- Items in user wishlists
CREATE TABLE IF NOT EXISTS Wishlist_Items (
    wishlist_ID INT NOT NULL,
    item_ID INT NOT NULL,
    item_name VARCHAR(100),
    PRIMARY KEY (wishlist_ID, item_ID),
    FOREIGN KEY (wishlist_ID) REFERENCES Wishlist(wishlist_ID) ON DELETE CASCADE,
    FOREIGN KEY (item_ID) REFERENCES Item(item_id) ON DELETE CASCADE
);

-- ============================================
-- RENTING TABLE
-- ============================================
-- Rental orders/transactions
-- status: 'pending' (waiting for renter approval), 'approved' (confirmed), 'rejected', 'completed'
-- rental_hours: Number of hours the rentee can keep the item (set by renter when approving)
CREATE TABLE IF NOT EXISTS Renting (
    rent_ID INT PRIMARY KEY,
    renter_ID INT NOT NULL,
    rentee_ID INT NOT NULL,
    item_ID INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    renting_time VARCHAR(50),
    return_time VARCHAR(50),
    price DECIMAL(10, 2) NOT NULL,
    date DATE,
    status VARCHAR(20) DEFAULT 'pending',
    rental_hours INT DEFAULT NULL,
    FOREIGN KEY (renter_ID) REFERENCES Profile(profile_ID) ON DELETE CASCADE,
    FOREIGN KEY (rentee_ID) REFERENCES Profile(profile_ID) ON DELETE CASCADE,
    FOREIGN KEY (item_ID) REFERENCES Item(item_id) ON DELETE CASCADE
);

-- ============================================
-- COMMENTS TABLE
-- ============================================
-- Links profiles to items they commented on
CREATE TABLE IF NOT EXISTS Comments (
    profile_ID INT NOT NULL,
    item_ID INT NOT NULL,
    PRIMARY KEY (profile_ID, item_ID),
    FOREIGN KEY (profile_ID) REFERENCES Profile(profile_ID) ON DELETE CASCADE,
    FOREIGN KEY (item_ID) REFERENCES Item(item_id) ON DELETE CASCADE
);

-- ============================================
-- COMMENT_TEXTS TABLE
-- ============================================
-- Actual comment text (Note: Each user can only have one comment text total)
CREATE TABLE IF NOT EXISTS Comment_Texts (
    profile_ID INT PRIMARY KEY,
    comment_text TEXT NOT NULL,
    FOREIGN KEY (profile_ID) REFERENCES Profile(profile_ID) ON DELETE CASCADE
);

-- ============================================
-- TEXT TABLE
-- ============================================
-- Conversation threads between renter and rentee
CREATE TABLE IF NOT EXISTS Text (
    conversation_ID INT PRIMARY KEY,
    renter_ID INT NOT NULL,
    rentee_ID INT NOT NULL,
    item_ID INT NOT NULL,
    FOREIGN KEY (renter_ID) REFERENCES Profile(profile_ID) ON DELETE CASCADE,
    FOREIGN KEY (rentee_ID) REFERENCES Profile(profile_ID) ON DELETE CASCADE,
    FOREIGN KEY (item_ID) REFERENCES Item(item_id) ON DELETE CASCADE
);

-- ============================================
-- TEXTS_OF_TEXT TABLE
-- ============================================
-- Actual message texts for conversations
CREATE TABLE IF NOT EXISTS Texts_of_Text (
    conversation_ID INT PRIMARY KEY,
    texts TEXT,
    FOREIGN KEY (conversation_ID) REFERENCES Text(conversation_ID) ON DELETE CASCADE
);

-- ============================================
-- LEADER_BOARD TABLE (REMOVED - NOT NEEDED)
-- ============================================
-- This table has been removed as leaderboard functionality is no longer used
-- If you need to recreate it, uncomment the following:
/*
CREATE TABLE IF NOT EXISTS Leader_Board (
    item_ID INT NOT NULL,
    item_name VARCHAR(100),
    category VARCHAR(50),
    position INT,
    score INT,
    PRIMARY KEY (item_ID),
    FOREIGN KEY (item_ID) REFERENCES Item(item_id) ON DELETE CASCADE
);
*/

-- ============================================
-- ADD COLUMNS FOR EXISTING DATABASES (if upgrading)
-- ============================================
-- If you already have the database and need to add these columns,
-- uncomment and run these lines:
-- ALTER TABLE Item ADD COLUMN description TEXT AFTER name;
-- ALTER TABLE Renting ADD COLUMN quantity INT NOT NULL DEFAULT 1 AFTER item_ID;
-- ALTER TABLE Renting ADD COLUMN status VARCHAR(20) DEFAULT 'pending' AFTER date;
-- ALTER TABLE Renting ADD COLUMN rental_hours INT DEFAULT NULL AFTER status;

-- ============================================
-- DATABASE CREATION COMPLETE
-- ============================================
-- All tables have been created successfully!
-- You can now use the website with this database.
