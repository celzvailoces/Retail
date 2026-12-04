# RetailHubPh

RetailHubPh is a native PHP and MySQL business management app for small retail businesses. It includes user authentication, products and stock monitoring, sales, expenses, supplier and customer directories, and financial summaries.

## Run locally with XAMPP

1. Copy the project folder into `C:\xampp\htdocs\`.
2. Start Apache and MySQL from the XAMPP Control Panel.
3. Keep the default local database settings in `config.php`, or update them to match your MySQL account. The application database is named `retail`. When MySQL is reachable, RetailHubPh creates the database and any missing application tables from `database.sql` (the MySQL account needs permission to create databases/tables). Alternatively, in phpMyAdmin select **Import** and import `database.sql`.
4. Open `http://localhost/Retail%20and%20small%20Businesses/`. On first use, create the owner account; its email and password are the web-app login. The first registered user becomes the administrator.
5. Add staff accounts from **Team access**. Staff can record operational activity; only admins can manage team accounts and reset team passwords.

## Local accounts and passwords

| Account | Username / email | Password |
| --- | --- | --- |
| MySQL (default XAMPP only) | `root` | *(blank)* |
| RetailHubPh owner | The email entered during first-run registration | The password chosen during first-run registration |
| RetailHubPh staff | Created by an administrator in **Team access** | The temporary password set by the administrator |

RetailHubPh does **not** ship with a shared default app password. This avoids putting a known administrator password into every installation. If the owner account already exists, sign in with the email and password chosen during registration; an administrator can reset staff passwords from **Team access**.

The application requires PHP 8.1+ with PDO MySQL enabled and MySQL 5.7+ (or a compatible MariaDB release). Passwords are stored with PHP's `password_hash()`. All database writes use PDO prepared statements, and state-changing forms are protected by CSRF tokens.

## Business calculations

- Sales store the product cost at the time of sale, so later product price changes do not rewrite historical cost of goods sold.
- Net profit is calculated as sales revenue minus recorded cost of goods sold minus recorded expenses.
- Inventory is reduced atomically when a sale is recorded. The current sale form supports one product per transaction.
- Expiration notices cover products expiring today through the next 30 days.

## Ordering and inventory

- **Store owner** is the existing administrator role. Owners open **Team access** from their account menu to create or reset a cashier account and see each cashier's unique ID. Existing staff accounts can sign in at `cashier.php` using their current credentials. Cashiers can find their ID in **My profile**.
- New customers can register at `customer.php?mode=register`. If their email is already on a customer record, the owner can create or reset their login from **Customers**. Customers sign in at `customer.php` to see purchases recorded under their customer record and change their password.
- Add an address when creating a supplier or distributor, or edit it later in the partner's details.
- Products have an optional, searchable **Brand name**. In **Suppliers & distributors**, choose the partner type when adding a business. In **Customers**, choose **Retail store** for a business customer that should appear in the sales customer list.
- In **Purchase orders**, record a product and quantity ordered from a supplier or distributor. Each order gets a unique number such as `PO-000001`. Select **Receive in full** when the order arrives. RetailHubPh generates a delivery reference such as `DR-000001`, records the receipt, and increases stock together. Cancelling a pending order leaves inventory unchanged.
- Use **Deliveries → Add delivery** to record stock that arrived without a purchase order. Delivery history includes receipts linked to purchase orders.
- On **Stocks**, store owners can add stock or remove units with a reason, such as damage or expiry. The movement history shows receipts, sales, and manual removals. Stock out cannot exceed the quantity on hand.

## Live dashboard data

The overview dashboard refreshes its sales, profit, expense, inventory, low-stock, expiry, recent-sale, and chart data from MySQL every 30 seconds while the page is open. Use **Refresh now** to request an immediate update. Updates pause while the browser tab is hidden and resume when it becomes active. This uses authenticated HTTP polling; Apache, PHP, and MySQL must remain running.

Use the moon/sun button in the header to switch between light and dark mode. Your preference is saved in this browser.

If the dashboard and reports are empty, add your own products, sales, and expenses from the navigation. Administrators can also select **Load sample data** on the empty dashboard or reports page to preview six months of example records. Sample sales and expenses are attributed to an active staff account. Sample data is only offered while there are no product, sale, or expense records, and it is not actual business activity.

The forgot-password screen directs users to an administrator. An admin can set a temporary password from **Team access**; the user can then change it in **My profile**.

## Forecasts and daily operations

- The admin **AI Prediction Report** refreshes every 30 seconds while visible. It shows sales and profit estimates, stock and demand forecasts, expiry alerts, and business recommendations. Five interactive Chart.js charts use date-range filters. Chart.js loads from jsDelivr, and the PHP summaries remain available if the CDN cannot be reached.
- **Add delivery** adds delivered units and records the delivery reference and administrator. The dashboard lists the 20 most recent deliveries. Existing installations create the receipt table on the next request.
- Staff can open **Daily worklist** for their own sales totals by payment method and a worklist of low, out-of-stock, and expiring products. New sales and expenses recorded by staff are attributed to the signed-in account.
- Forecasting runs in PHP against existing MySQL records and excludes sample transactions and the current partial day. Sales projections use a moving average over up to 28 completed days. They require at least seven completed days of history and sales on three days in the last 28 days. Profit uses recent revenue, cost of goods sold, and expense trends. Net profit projections require recorded expenses.
- Product demand weights more recent days more heavily. Stock depletion uses average daily units sold. The restock recommendation covers seven days of average sales plus the configured minimum stock, less current stock. The inventory chart lets you compare other planning horizons. Expiry exposure is valued at purchase cost, and gross margins below 10% are flagged.

## Configuration and deployment

The included database credentials are for a typical local XAMPP installation only. Before deploying to a public server, set a non-root database account and a strong database password, enable HTTPS, and configure server-side backups and access controls.

## Install on a phone

Open RetailHubPh using a server address reachable from the phone. Use HTTPS with a certificate the phone trusts. A desktop's `localhost` address only works on that desktop. Apache and MySQL must be running when users access the system.

- **Android:** Sign in as an administrator or staff member, choose **Install app**, and select **Download Android APK**. Open the downloaded package and follow the Android installation prompts. Open RetailHubPh, enter the site's HTTPS address, and tap **Open RetailHubPh**. The launcher saves the address and opens the site in your browser.
- **iPhone and iPad:** Open the site in Safari, tap **Share → Add to Home Screen**, enable **Open as Web App** if offered, and tap **Add**. Open the new Home Screen icon and sign in.

To rebuild the Android APK on Windows, use `android/build-apk.ps1` with a JDK, Android SDK Build Tools 35, the Android 35 platform JAR, and the original PKCS#12 signing keystore. Set `RETAILHUBPH_APK_PASSWORD` in the build process environment. The script verifies the signature and writes the package to `downloads/retailhubph.apk`. Keep the signing key outside the web directory and reuse it for updates. Increment `android:versionCode` before releasing an update.
