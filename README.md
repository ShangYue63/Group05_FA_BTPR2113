# Group05_FA_BTPR2113 — Online Food Pre-Order & Collection Management System

## Project Structure
- `SourceCode/Web_System_Files/` — Native PHP + MySQL system (UI, CRUD, PHP processing)
- `SourceCode/Laravel_App/` — Laravel 13 MVC module
- `Database/Group05.sql` — Database script
- `Report/` — Final system design report
- `Presentation/` — Slides and demo video

## Setup (Native PHP)
1. Install XAMPP / Laragon
2. Copy `SourceCode/Web_System_Files/` into `htdocs/foodpreorder/`
3. Import `Database/Group05.sql` into phpMyAdmin (database: `food_preorder`)
4. Visit `http://localhost/foodpreorder/`

## Test Accounts
| Role | Email | Password |
|---|---|---|
| Admin | admin@example.com | 123456 |
| Customer | (register via register.php) | — |

## Database
- Name: `food_preorder`
- Tables: `users`, `menu_items`, `orders`, `order_items`
