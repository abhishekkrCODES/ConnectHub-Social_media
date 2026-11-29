# ConnectHub – Social Media Web Application

> A complete, fully functional social media platform built with **HTML5 · CSS3 · Vanilla JavaScript · Core PHP · MySQL**

---

## 🚀 Features

| Feature | Status |
|---|---|
| User Registration & Login | ✅ |
| Password hashing (bcrypt) | ✅ |
| CSRF Protection | ✅ |
| PDO Prepared Statements | ✅ |
| Session Management | ✅ |
| Profile View & Edit | ✅ |
| Profile Picture Upload | ✅ |
| Create / Delete Posts | ✅ |
| Image Upload with Validation | ✅ |
| Like / Unlike (AJAX) | ✅ |
| Comments (AJAX) | ✅ |
| Delete Own Comments | ✅ |
| Follow / Unfollow (AJAX) | ✅ |
| Home Feed (following + self) | ✅ |
| Explore Page | ✅ |
| Search Users | ✅ |
| In-app Notifications | ✅ |
| Unread Notification Badge | ✅ |
| Suggested Users | ✅ |
| Responsive Design (mobile) | ✅ |
| Mobile Bottom Navigation | ✅ |
| Toast Notifications (UI) | ✅ |

---

## 🛠 Technology Stack

- **Frontend:** HTML5, CSS3 (custom design system with CSS variables), Vanilla JavaScript
- **Backend:** Core PHP 8+, PDO
- **Database:** MySQL 5.7+ / MariaDB
- **Environment:** XAMPP (Apache + MySQL)

---

## 📁 Project Structure

```
connecthub/
├── index.php               ← Redirect based on auth state
├── login.php               ← Login page
├── register.php            ← Registration page
├── logout.php              ← Destroy session and redirect
├── home.php                ← Authenticated home feed
├── explore.php             ← Explore all posts and users
├── notifications.php       ← In-app notifications
├── database.sql            ← Full DB schema + sample data
│
├── config/
│   └── database.php        ← PDO connection + constants
│
├── includes/
│   ├── auth.php            ← Session guard (require login)
│   ├── functions.php       ← Shared helper functions
│   ├── header.php          ← HTML <head>
│   ├── sidebar.php         ← Left sidebar + mobile nav
│   ├── footer.php          ← Closing tags + JS
│   └── post-card.php       ← Reusable post card partial
│
├── pages/
│   ├── profile.php         ← User profile
│   ├── edit-profile.php    ← Edit profile + change picture
│   └── search.php          ← Search users
│
├── actions/
│   ├── create-post.php     ← AJAX: create post
│   ├── delete-post.php     ← AJAX: delete post
│   ├── like-post.php       ← AJAX: like/unlike
│   ├── comment.php         ← AJAX: add/fetch/delete comments
│   ├── follow.php          ← AJAX: follow/unfollow
│   └── get-users.php       ← AJAX: followers/following list
│
├── assets/
│   ├── css/
│   │   ├── style.css       ← Main design system
│   │   ├── auth.css        ← Auth pages styling
│   │   └── responsive.css  ← Mobile-first responsive layout
│   ├── js/
│   │   └── script.js       ← All client-side interactivity
│   └── images/
│       └── default.png     ← Default profile picture
│
└── uploads/
    ├── profiles/           ← User profile pictures
    └── posts/              ← Post images
```

---

## ⚙️ Setup Instructions

### Prerequisites
- [XAMPP](https://www.apachefriends.org/) installed on Windows
- PHP 8.0 or higher
- MySQL 5.7+ / MariaDB 10+

### Step 1 – Copy Files

1. Copy the entire `connecthub/` folder to:
   ```
   C:\xampp\htdocs\connecthub\
   ```

### Step 2 – Start XAMPP

1. Open **XAMPP Control Panel**
2. Start **Apache** and **MySQL**

### Step 3 – Import Database

1. Open your browser and go to: `http://localhost/phpmyadmin`
2. Click **Import** in the top navigation
3. Click **Choose File** and select `connecthub/database.sql`
4. Click **Go**

   _The database `connecthub_db` will be created with all tables and sample data._

### Step 4 – Configure Database (if needed)

If your MySQL has a password set, open:
```
connecthub/config/database.php
```
Update the credentials:
```php
define('DB_USER', 'root');
define('DB_PASS', 'your_password_here');
```

### Step 5 – Run the Application

Open your browser and visit:
```
http://localhost/connecthub/
```

---

## 🔑 Demo Login Credentials

After importing `database.sql`, three sample accounts are available:

| Full Name | Username | Email | Password |
|---|---|---|---|
| Alice Johnson | `alice` | alice@example.com | `Password1!` |
| Bob Smith | `bob` | bob@example.com | `Password1!` |
| Clara Williams | `clara` | clara@example.com | `Password1!` |

> ⚠️ **Note:** The sample password hashes in `database.sql` are pre-computed. If they don't work, register a new account — registration and login are fully functional.

---

## 🔒 Security Implemented

- ✅ `password_hash()` with BCRYPT (cost 12) + `password_verify()`
- ✅ PDO prepared statements (no raw SQL interpolation)
- ✅ CSRF tokens on all state-changing forms and AJAX requests
- ✅ `htmlspecialchars()` / `e()` escaping on all output
- ✅ `session_regenerate_id(true)` after login
- ✅ Secure, HttpOnly, SameSite=Lax session cookies
- ✅ Authorization checks before every delete/edit action
- ✅ Upload validation: MIME type via `finfo`, size limit (5 MB), random filenames
- ✅ No executable file extensions allowed in uploads
- ✅ Database credentials never exposed in frontend code

---

## 🧪 Testing Instructions

### Authentication
1. Visit `http://localhost/connecthub/register.php` → Register a new user
2. Log out → Log in with username **or** email
3. Try wrong password → Should see error message

### Posts
1. Create a text post → Appears instantly in feed
2. Create a post with an image → Image uploads and displays
3. Delete your own post → Post removed without page reload

### Social
1. Go to Explore → Follow a user
2. Return to Home → That user's posts appear in feed
3. Like a post → Heart fills, count updates (AJAX)
4. Comment on a post → Comment appears without page reload
5. Delete your comment → Removed without page reload

### Notifications
1. Log in as `alice` → Like/comment on `bob`'s post
2. Log in as `bob` → Check Notifications → Should see the notification

### Profile
1. Visit your profile → Posts shown in grid
2. Click Edit Profile → Update name and bio
3. Change profile picture → Updates everywhere

### Search
1. Visit Search page → Search for "alice" → Results appear
2. Click result → Goes to that user's profile

---

## 📝 Notes for College Submission

- All database interactions use PDO prepared statements — safe against SQL injection.
- CSRF protection is implemented for every POST form and every AJAX action.
- The application follows an MVC-like separation: config, includes (helpers), pages, actions.
- JavaScript uses the Fetch API for AJAX; the PHP backend handles all business logic.
- The UI is fully responsive with a mobile bottom navigation bar.
- No external CSS frameworks (Bootstrap/Tailwind) or JavaScript frameworks (React/Vue) are used.

---

*Built for educational purposes — ConnectHub College Project*
