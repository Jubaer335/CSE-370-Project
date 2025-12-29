# Tool Rental Website

A minimal tool rental website built with HTML, CSS, PHP, and MySQL, designed to run on XAMPP.

## Features

1. **User Authentication** - Register and login system with Profile, Renter, and Rentee roles
2. **Item Listings** - Users can list items they want to rent out (as Renters)
3. **Search Functionality** - Search items by name or category
4. **Shopping Cart** - Add items to cart with quantity selection
5. **Order Tracking** - Track orders as both rentee and renter using Renting table
6. **Messaging System** - Text messaging between renter and rentee using Text and Texts_of_Text tables
7. **Wishlist** - Save favorite items for later
8. **Comments & Reviews** - Comment on items using Comments and Comment_Texts tables
9. **Leaderboard** - See top items based on position and score from Leader_Board table
10. **User Profile** - Manage profile information with location details

## Database Schema

The project uses a custom database schema with the following main tables:
- **Profile** - User profiles with location information
- **Renter** - Users who rent out items
- **Rentee** - Users who rent items
- **Item** - Items available for rent
- **Cart** & **Cart_Items** - Shopping cart system
- **Renting** - Rental orders/transactions
- **Text** & **Texts_of_Text** - Messaging system
- **Wishlist** & **Wishlist_Items** - Wishlist functionality
- **Comments** & **Comment_Texts** - Comment system
- **Leader_Board** - Leaderboard rankings

## Setup Instructions

### 1. Install XAMPP
- Download and install XAMPP from https://www.apachefriends.org/
- Start Apache and MySQL services from XAMPP Control Panel

### 2. Database Setup
1. Open phpMyAdmin (usually at http://localhost/phpmyadmin)
2. Create a database named `project` (or use your existing database)
3. Run the SQL commands from your database schema to create all tables
4. Make sure the `password` column exists in the Profile table (ALTER TABLE Profile ADD COLUMN password VARCHAR(255) NOT NULL;)

### 3. Configure Database Connection
Edit `config/database.php` if needed (default settings work for XAMPP):
- DB_HOST: localhost
- DB_USER: root
- DB_PASS: (empty by default in XAMPP)
- DB_NAME: project

### 4. Place Files in XAMPP
- Copy all project files to `C:\xampp\htdocs\Website` (Windows) or `/Applications/XAMPP/htdocs/Website` (Mac)
- Or if you're already in the Desktop/Website folder, you can create a symlink or move files

### 5. Access the Website
- Open your browser and go to: `http://localhost/Website`
- Or if you placed files directly in htdocs: `http://localhost/index.php`

## Project Structure

```
Website/
├── config/
│   └── database.php          # Database configuration
├── includes/
│   ├── header.php            # Header with navigation
│   └── footer.php            # Footer
├── css/
│   └── style.css             # Minimal CSS styling
├── index.php                 # Homepage with search
├── login.php                 # Login page
├── register.php              # Registration page
├── logout.php                # Logout handler
├── profile.php               # User profile
├── my_items.php              # List/manage user's items (Renters only)
├── item_detail.php           # Item details page
├── add_comment.php           # Add comment handler
├── cart.php                  # Shopping cart
├── orders.php                # Order tracking (Renting table)
├── messages.php              # Messaging system
├── wishlist.php              # Wishlist
└── leaderboard.php           # Item leaderboard
```

## Usage

1. **Register/Login**: Create an account and choose to be a Renter, Rentee, or both
2. **List Items**: Go to "My Items" (Renters only) to add items you want to rent out
3. **Browse Items**: Use the search bar on homepage to find items
4. **Rent Items**: View item details, add to cart, and checkout (Rentees only)
5. **Manage Orders**: View orders as both rentee and renter
6. **Message Users**: Communicate with renters/rentees through messages
7. **Review Items**: Leave comments on items you've used

## Key Database Relationships

- A user can be both a Renter and Rentee
- Items are linked to Renters via profile_ID
- Cart is linked to Profile via Profile_has_Cart
- Renting table links Renters, Rentees, and Items
- Text table creates conversations between Renters and Rentees for specific Items
- Comments link Profiles to Items

## Notes

- The website uses minimal styling for a clean, simple look
- All images are optional (placeholder divs will show if no image)
- Password hashing is implemented for security
- SQL injection protection using prepared statements
- Session management for user authentication
- Users must register as Renters to list items
- Users must register as Rentees to rent items

## Troubleshooting

- **Database connection error**: Check if MySQL is running in XAMPP and database name is correct
- **Page not found**: Ensure files are in the correct htdocs directory
- **Permission errors**: Check file permissions (should be readable by web server)
- **Table not found**: Make sure all tables are created according to your schema
- **Registration fails**: Ensure password column exists in Profile table
