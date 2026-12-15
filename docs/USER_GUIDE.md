# User Guide: Mr Printer & Tuner POS

> **Status: growing with each phase.** Sections 1, 5, 6 (suppliers) and 10 are written (Phases 2 and 3). The others are filled in when their module is built; the phase is shown in brackets. The guide is written for shop staff in plain language.

## 1. Getting started

**Opening the system.** On any shop computer or tablet, open Chrome or Edge and go to the address your administrator gave you (for example `http://192.168.1.10`). You do not need the internet.

**Logging in.** Type your username and password. If you type the password wrong five times, the system makes you wait a minute before trying again. This protects your account.

**First login.** When an administrator creates your account or resets your password, you are asked to choose a new password straight away. Pick one only you know (at least 8 characters). You cannot use the system until you have done this.

**Changing your password later.** Click your name at the top right, then *Change my password*. Other computers where you were logged in are signed out.

**Logging out.** Click your name, then *Log out*. Always log out when you leave the counter.

**What you can see.** The menu on the left only shows what your role allows. Cashiers and technicians never see product cost or profit. If you need something you cannot see, ask an administrator or manager.

**Sensitive actions ask for your password again.** Downloading a backup, changing roles and resetting someone's password all ask you to type your own password once more. After you do, you are not asked again for 10 minutes.

## 2. Selling at the counter (POS)

Open **Selling → Point of sale**. The search box already has the cursor.

### Making a sale
1. **Add products.** Scan the barcode (the scanner presses Enter for you), or type a name, SKU or model and press **Enter** when you see the right one, or click it. The same product again raises its quantity by one. The grid below the search box shows your fast-moving products, and the coloured buttons filter by category. Services (such as a toner refill) can be sold like any product and do not use stock.
2. **Check the cart.** Change a quantity with − / + (or the keys + and −), type a different price or a discount (rupees or %) on a line if you are allowed, type an invoice discount, and add a serial number where the product has a warranty. A red line means there is not enough stock. The big **Total** is what the customer pays.
3. **Pay.** Press **Pay (F9)**. Cash is filled in with the exact total. Below it is the **cash calculator**: press the notes the customer hands over (**+5,000**, **+1,000**, **+500** … each press adds; the first press replaces the exact amount), or a round amount offered next to **Exact** (the bill rounded up to the next 100, 500, 1,000 or 5,000), or type it on the keypad (**⌫ Back** and **Clear** correct it). The screen shows **Received** and, in large green figures, the **Change to return**; both are printed on the receipt. To split a payment, **+ Add another payment method** (for example part cash, part card); bank, wallet and cheque payments ask for a reference number. Only cash can be handed over in excess. The walk-in customer must pay in full.
4. **Complete (F10).** The sale is saved in one step: the stock is taken out, the payments are recorded and the invoice gets its number (INV-000001 …). The receipt prints by itself (Settings → Printing), the screen shows the change to give, and the till is ready for **Next customer**. If the screen shows an error, nothing was charged: fix it and press Complete again. Pressing Complete twice, or the connection dropping, never makes two sales.

### When a manager must approve
A discount above your limit, a changed price, the wholesale list, or a price below the lowest allowed asks for a manager. The manager **types their own username and password** into the box that appears on your screen, and the same sale goes through (the approval works once, for two minutes). A manager cannot approve a price below the lowest allowed: that is for the administrator.

### Hold, resume, clear
**Hold (F8)** puts the customer's items aside under a name so you can serve someone else; **Held carts** lists yours and **Resume** brings one back (the screen warns if a price changed while it was waiting). A held cart reserves no stock. **Clear** empties the cart. If the page is closed or refreshed by accident, the cart comes back.

### Keys
F2 search · **F4 choose the customer** · F8 hold · F9 pay · F10 complete · Esc closes a box · + and − change the quantity of the line you are in.

### Sales history, reprints and cancelling
**Selling → Sales** lists invoices (cashiers see their own; managers see everyone's) with filters for date, cashier and payment method. Open an invoice to see its lines and payments (managers also see the cost and profit). **Print receipt (copy)**, **Print A4 invoice (copy)** and **Download PDF** are marked DUPLICATE and recorded. A manager can **cancel** an invoice made by mistake (password and reason): the goods go back into stock and the payments are cancelled, nothing is deleted. Managers can do this within 24 hours; an administrator at any time; never after goods were returned.
- Scanning or searching products, quantities, discounts and manager approval
- Choosing a customer, taking payment (cash, card, bank, Easypaisa/JazzCash, split), credit and partial payment
- Holding and resuming a sale, printing the receipt or A4 invoice, reprinting
- Voiding a sale (managers), keyboard shortcuts

Under each product the bill shows its **brand, model and description** as they are on the product page (up to 300 letters of the description), on receipts, A4 invoices, PDFs and the parts on service invoices. Either can be switched off in *Settings → Receipt text*.

## 3. Customers & collecting payments

### Customers
Open **Customers → Customers**. Search by name, phone, code or company. **Add customer** asks for a name (everything else is optional): phone, WhatsApp, address, notes. If the phone number already belongs to someone, the screen tells you who and asks you to tick "save anyway" (two people can share a shop number). A customer you stop dealing with is **deactivated**, not deleted: they keep their history but cannot buy. Only a customer with no invoices or payments can be deleted.

A **manager** decides how a customer may buy: **Retail or Wholesale prices**, whether they may buy **on credit**, and an optional **credit limit** (leave it empty for no limit). A cashier can add a customer but not give credit.

The customer's page shows what they owe, the unpaid invoices (oldest first), recent sales and payments, and the account history. **Sell to this customer** opens the till with them already chosen. Only the **Administrator** can enter an **opening balance** (money a customer already owed when you started using the system): once, with a reason and the password. A later correction is a separate "balance adjustment", always with a reason.

### Selling to a customer at the till
Press **F4** (or **Choose customer**) and type a name, phone number or code; click the customer. **Add a new customer** is in the same box. The customer's price list is used automatically. If you do not choose a customer, the sale is to the **walk-in customer**, who pays in full.

- **Credit.** On the payment screen type only what the customer pays now (or press **Put it all on account**): the rest is **left on account** and shown on the receipt screen. It only works for a customer marked "allow credit". If it would take them over their credit limit the till says so and a manager must approve it, like a discount.
- **Customer credit.** If a customer has paid more than they owed, the till shows "holds credit" and **Use their credit** pays the sale from it; nothing goes into the cash drawer.

### Collecting a payment
**Customers → Customer payments → Collect a payment** (or **Collect a payment** on a customer's page, **Collect payment** on an invoice). Choose the customer, type the amount and how they paid. By default the money settles their **oldest invoices first**; you can instead choose which invoices it pays, or keep it as an **advance**. If they pay more than they owe, the extra stays as their credit. After **Record payment** a receipt (RCP-…) opens to print.

If a payment was entered by mistake, a manager opens it and presses **Cancel this payment** (reason and password): the invoices become unpaid again and the account is corrected; nothing is deleted. Then enter the correct payment.

### Statements and who owes you
On a customer's page, **Print statement** (or **PDF**) shows every sale and payment in date order with a running balance, for any date range, and can be printed or saved as a PDF to give or send to the customer. **Customers → Who owes us** lists every customer with unpaid invoices by age (today, 1–30, 31–60, 61–90 and over 90 days) so you know whom to call first; tick "list every invoice" for the detail. The dashboard shows the total owed to you.

### Who can see what
Cashiers see balances and can collect money; only managers cancel a payment. Technicians can find a customer but never see any money.
## 4. Repair, service & refill jobs

### Receiving a device
**Service → Service jobs → Receive a device.** Find the customer (name, phone or code) or leave it empty for a **walk-in customer** (then type their name and phone number: the shop needs it to call). Choose the **type of service** and what the device is, then the brand, model, serial number, the problem the customer reported and what came with it (cable, tray…). Add the **promised date**, mark it **urgent** if it is, and choose the **technician**. If the service has a usual charge (for example a toner refill) it is added to the job when the box is ticked. You can take an **advance** at the same time. When you press **Receive the device** the job gets a number (JOB-000001…) and the **slip** prints, with a barcode and the shop's terms. Give the slip to the customer.

### Finding a job
**Service → Service jobs.** The tabs show **Open**, **Ready to collect** (completed, waiting for the customer), **Overdue**, **Delivered** and **Cancelled**. Type a job number, a name, a phone number, a serial number or a model in the box. Scan or type the number from a slip and press Enter: the job opens.

### Working on a job
Open a job to see the card, the lines, the money, the history and the actions. A **technician** sees only the jobs assigned to them, and never any money.
- **Move the job on** with *Change status*: Received → Inspection pending → Diagnosing → Waiting for approval → Approved → In progress ⇄ Waiting for parts → Completed. A refill can go straight from Diagnosing to In progress. When the customer approves the estimate, choose how (in person, by phone, WhatsApp). A completed job can be reopened with a reason. Every move is written in the history.
- **Parts:** from Diagnosing onwards, search the stock and **Add part**: it leaves the stock at once and is billed at the product's price. **Remove** puts it back in stock, or **write it off** (with a reason) if it cannot be reused.
- **Charges, estimate, discount:** add labour or refill charges, type the estimate you gave the customer and any discount on the whole job (technicians and managers).
- **Advance:** *Take an advance* any time the job is open; it is a numbered receipt and shows on the job. It can never be more than the job is worth.
- **WhatsApp** opens a message to the customer ("your job is ready…"); it needs the internet only at the moment you click.

### Delivering and invoicing
When the job is **Completed**, open it and use **Deliver and invoice**. The form starts with what is still to pay in cash; split it over several methods if needed, or use the customer's credit. If the customer hands over more cash, the screen shows the **change to give**. A named customer who is allowed credit can leave part unpaid (it stays on their account, and you can collect it later from *Customers → Collect a payment*); the **walk-in customer pays in full**. Delivering gives the job its **service invoice number** (SRV-000001…), prints the invoice and **locks the job**. Invoices can be reprinted (marked DUPLICATE) or saved as a PDF.

### Cancelling
A manager opens the job and uses **Cancel this job…** (not possible once it is completed: reopen it first). Give the reason, say for each part whether it goes **back to stock** or is **written off**, and for money the customer paid in advance whether to **keep it as their credit** or **hand it back** (a walk-in customer always gets it back). Nothing is deleted.

### Service types
**Service → Service types** (managers): add a type, give it a usual charge, switch it off when you stop offering it.
## 5. Products & stock

### Finding a product
*Products.* Type in the search box: it looks in the name, SKU, barcode and model at once. Typing or scanning an exact SKU or barcode puts that product first. Use the filters for category, brand, stock level (in stock / low / out) and active or inactive.

### Adding a product
*Products → New product.* Choose **Stock item** for things you count (a toner) or **Service** for things you do not (repair labour). Fill in the name, category, unit and sale price. Everything else is optional.
- **SKU:** leave it empty and the system gives the next number (P-000001). If you type one, use letters, digits and ordinary symbols only (no accented letters), because it can be printed as a barcode.
- **Barcode:** click the box and scan the product, or type it. It must be different from every other product's barcode and SKU, otherwise the scanner could pick the wrong one.
- **Stock you have now / Cost of each:** if you already hold the product, enter how many you have counted and what each cost you. This is recorded as *Opening stock*. Stock cannot be typed in again later: it changes through purchases, sales and adjustments, so there is always a record of why.
- **Unit:** pieces, boxes, grams, millilitres and so on. Only units such as grams and ml accept decimals (for example 2.5 g of toner powder).
- **Lowest allowed price** stops a cashier selling below it. **Warn me when stock is at or below** overrides the shop-wide low-stock level for this product.

Managers see the **average cost** and **margin** on the product page. Cashiers and technicians never see cost or profit anywhere.

### Changing prices
Only people with the *change prices* permission can change a price. Everyone else sees the prices but cannot edit them. Every price change is recorded in the audit log with the old and the new price.

### Deactivate or delete?
- **Deactivate** hides the product from sales and pickers but keeps all its history in reports. Use this for products you no longer sell.
- **Delete** is only possible for a product that never had any stock activity (for example one entered by mistake), and asks for your password.

### Pictures
Upload a PNG, JPG or WebP up to 2 MB on the product form. The system re-saves it as a smaller JPEG and keeps it safe on the server; it is included in every backup.

How big pictures are shown is set by the administrator in *Settings → Product pictures*: a width and a height (in pixels) for the **products list**, the **till's quick picks and search results**, and the **product page**. A preview follows the numbers while you type. A picture is never stretched, and no picture has to be uploaded again.

### Categories, brands and units
*Categories & brands.* Categories go two levels deep (for example *Printer Parts › Drums*). Anything in use cannot be deleted; untick *Active* to hide it. The unit **Allows decimals** setting cannot be turned off once products in that unit have stock history.

### Importing your product list from Excel
*Products → Import.*
1. **Download the template** and fill in one product per row (only *name* is required). Common headers such as *price*, *cost* and *qty* are understood.
2. Save as **.xlsx** or **.csv** and upload it. You get a **checked preview**: how many rows are ready, which new categories and brands will be created, and every problem with its row number.
3. If there is any problem, **nothing is imported**. Fix the file and upload it again. When all rows are fine, press **Import**.
4. Stock quantities in the file are recorded as one *Opening stock* document at the cost you gave. The import only **adds** products: a SKU or barcode that already exists is reported as an error.

### Stock levels
*Inventory → Stock* shows what is on the shelf, with counts of low and out-of-stock items (click a count to see them) and, for managers, the stock value. The dashboard also shows the products that need re-ordering.

### The stock card
*Inventory → Stock card* (or **Stock card** on a product) lists every movement: what happened, how much, the stock before and after, who did it and which document it came from. Entries can never be edited or deleted. If a total ever disagrees with its history, the system checks this twice a day and shows a red warning on the dashboard.

### Adjusting stock
*Inventory → Adjust stock.* Use it for your opening stock, a stock count, or damaged, lost or found items.
1. Choose the **reason** and the date.
2. Search for each product (name, SKU, or scan the barcode) and choose **Add** or **Remove** and the quantity. The screen shows what the stock will become and warns you if you try to remove more than you have.
3. Press **Post adjustment**. All lines are saved together or not at all.

A mistaken adjustment is cancelled, not deleted: open it and use **Cancel this adjustment** (administrators, with a reason and your password). The opposite movements are written, so the history shows both.

### Barcode labels
*Barcode labels.* Search for products, enter how many labels each needs (or **Fill with stock on hand**), choose the label size and what goes on each label (**shop name**, **product name**, **price**; the shop name can be shortened for small labels), and press **Print labels**. The defaults are set once in *Settings → Barcode labels*, together with the label printer's resolution (203 or 300 dpi, on the printer's sticker).

**Font and text size (administrator):** in *Settings → Barcode labels* choose the **font**, the **font style** (standard, regular, bold, italic, bold italic) and the size in points of the **shop name**, the **product name**, the **code under the bars** and the **price**. *Automatic* fits the text to the label size. A preview shows the label before you save. If the sizes are too big for the label, the text is printed smaller, so that the barcode always keeps the height a scanner needs.

Sizes: label rolls 38 × 25, 50 × 25, 50 × 30 and 58 × 40 mm, and A4 sheets of 24 (70 × 37 mm), 21 (63.5 × 38.1 mm, like Avery L7160) and 65 (38.1 × 21.2 mm, like Avery L7651) labels; a sheet is printed exactly on the label positions and a new sheet starts when one is full. In the print box choose the paper size shown, margins **None** and scale **100%**.

The barcode follows the international standards and is never stretched to fill the label: a maker's EAN-13, UPC-A or EAN-8 number is printed as that GS1 barcode, any other code (the SKU) as Code 128 (ISO/IEC 15417). The narrowest bar is a whole number of printer dots and at least 0.25 mm (EAN/UPC: 0.264 mm, 80% size), the blank margins scanners need are kept on both sides (Code 128: 10 bars' width; EAN-13: 11 left, 7 right), the bars are at least 6.35 mm tall, and the code is printed underneath. A code too long for the chosen label is listed on the print page instead of being squeezed; print it on a wider label.
## 6. Purchases & suppliers

### Suppliers
*Suppliers.* Add each supplier with name, company, phone, WhatsApp, email, address and NTN. A supplier gets a code (SUP-000001) automatically. You can deactivate a supplier; one that has products, bills or payments cannot be deleted (administrators only). Click a supplier's name to open the **supplier account**: what you owe them (or the advance they hold of yours), the bills still to pay, recent purchases and payments, and the account statement.

### Entering supplier bills and receiving stock
1. **Purchases → + New purchase.** Choose the supplier, type the supplier's invoice number (optional) and the date.
2. **Add products:** type a name or SKU, or scan the barcode and press Enter. While you type, each result shows what you paid last (to this supplier, or in general), and the cost box is filled in for you. Enter the quantity and the cost of each product; a discount or tax for that line is optional.
3. Under **Extras on the invoice** enter the invoice discount, invoice tax and freight / loading, if any. **Landed each** shows what one unit really cost after its share of those extras; a red ▲ or green ▼ tells you how much dearer or cheaper it is than last time.
4. **Paid now?** is optional. Enter an amount and how you paid; whatever is not paid now stays on the supplier's account.
5. **Save draft** keeps the bill without any effect (no stock, no debt) so you can finish it later. **Save & receive stock** does it all at once: the stock goes up, the average cost is updated, the bill gets its number (PUR-000001 …) and the supplier is owed the total. It is all-or-nothing: if anything is wrong, nothing is saved and the draft stays a draft.

A received purchase cannot be edited. If it was entered wrongly, open it and use **Cancel this purchase** (Manager or Administrator; it asks for your password and a reason). The goods leave stock again and the supplier's account is corrected; nothing is deleted. It is refused if some of those goods have already been sold, because the stock is no longer there. **Money already paid on a cancelled bill is not lost**: it stays recorded as an advance with that supplier, which you can apply to the next bill.

The same supplier invoice number cannot be entered twice for one supplier (a cancelled purchase frees its number).

### Paying suppliers
**Supplier payments → + Pay a supplier** (or **Pay** on a bill or on the supplier's page). Choose the supplier, the amount, how you paid and, for bank transfers, wallets and cheques, the reference number. Then choose how the payment is applied:
- **Oldest bills first** (recommended): the screen shows which bills the money settles.
- **I will choose the bills:** type the amount for each bill, or press *full*.
- **Keep it as an advance:** the money is recorded but not applied to a bill yet.

Money paid beyond what is owed is kept as an advance. An advance can be applied later: open the payment and use **Apply the advance to open bills**. If a payment was recorded by mistake, open it and **Cancel this payment** (asks for your password and a reason): the bills it settled are open again.

### The supplier account and statement
Open a supplier to see the **balance** (amber = you owe them, blue = they hold an advance of yours), the bills still to pay, and the **account statement**: every purchase, payment, cancellation and adjustment with a running balance. Pick *From* and *To* dates to see a period (the figure carried forward from before is shown), and press **Print** for a statement you can hand to the supplier. The administrator can enter an **opening balance** (what you already owed when you started using the system, once per supplier) or a **correction**, always with a written reason; these cannot be edited afterwards, only offset by another entry.

### Payment methods
**Settings → Payment methods** lists Cash, Bank Transfer, Card, Easypaisa, JazzCash, Cheque and Customer Credit. The administrator can add methods (for example a particular bank), rename them, tick whether a reference number is required, change their order and switch them off. Cash and Customer Credit are needed by the system; a method that has been used can be switched off but not deleted.

### Returning goods to a supplier
Open **Purchase returns → Send goods back** (or press **Send goods back** on a received purchase).
1. Type the **purchase number** (PUR-000123) and press *Find purchase*, or choose a supplier for goods **without a bill**.
2. Type how many of each product go back. The page shows what was received, what was already sent back and what is in stock now, and works out the **credit** (what the supplier billed for those units, after the line's discount).
3. Say how the supplier settles it. The credit first **reduces what you still owe on that bill**. What is left over (the bill was already paid) either **stays as credit on the supplier's account** or the **supplier pays the money back** (choose how it was received).
4. Write the reason and press *Record the return*. You get a return number (PRN-000123) and a **return note** to hand to the supplier.
The goods leave your stock at what they cost to land. For goods without a bill you type the credit per unit. If you recorded a return by mistake, a manager can **cancel** it (reason and password): the goods come back into stock and the supplier's account and the bill are put back as they were. A purchase that has a return cannot be cancelled until the return is.

## 7. Returns
### Taking goods back from a customer
Open **Sales returns → Take goods back** (or **Return items** on an invoice; only managers can make a return, cashiers can look at them).
1. Type the **invoice number** from the customer's receipt and press *Find invoice*.
2. For each item type how many come back (never more than were sold, less what was already returned). Choose the **condition** (resellable, damaged, defective) and whether it goes **back in stock**: resellable items do, damaged ones do not and are written off at their cost. A warranty or serial number is shown when the item has one.
3. The page works out the value: **what the customer actually paid for those items**, after any discount, so nobody gets back more than they paid. Then it shows how it is settled: first **what they still owe on that invoice** is reduced; what is left is **money back** (choose cash, bank or wallet) or **store credit** (named customers; the walk-in customer always gets money back).
4. Write the reason and press *Record the return*. The return receipt (SRN-000123) prints; a copy can be printed later and is marked DUPLICATE.
**Store credit** is the customer's credit: at the till they pay with *Customer credit* (that is also how an exchange works: store credit now, the new sale next). A return made by mistake can be **cancelled** by a manager (reason and password) as long as the goods were not sold again and the store credit was not spent; an invoice that has a return cannot be cancelled. Returns show on the invoice, on the customer's page and in **Reports → Sales returns**.

## 8. Expenses
**Money → Expenses → Record an expense:** choose the category (Rent, Electricity, Salary, Internet, Transport, Maintenance, Tea / Refreshments, Office expense, Miscellaneous, or one you add under *Categories*), the date (not in the future), the amount, how it was paid, who was paid and what it was for. You can attach a photo or PDF of the bill (up to 5 MB); it is kept privately and opens only for people who may see expenses. The expense gets a number (EXP-000123).
You can **correct an expense only on the day it was entered** (managers); after that it can only be **cancelled** (reason and password) and entered again. A cancelled expense stays in the list but no longer counts anywhere. Expenses are for administrators and authorised managers only: **cashiers and technicians do not see this part of the system at all** (an administrator can give the permission to a role under Roles & permissions).

## 9. Reports & dashboard
### The dashboard
Managers and administrators see **Business at a glance** at the top of the dashboard: choose *Today, Yesterday, This week, This month, Last month* or your own dates. Each card shows the figure for the period and how it compares with the period just before: what was invoiced, what is left after returns, service jobs delivered, money received, what is still unpaid on the period's invoices, purchases and expenses. People allowed to see profit also see **gross profit** (with the margin) and **net profit**. Two charts show sales (and gross profit) by day, week or month, and the last 12 months against the year before; below them are the best sellers and the latest sales, payments, expenses and service jobs. Cashiers and technicians see only what their role allows (a technician sees "My open jobs").

### Reports
**Money → Reports** lists every report you may open: sales summary, sales register, sales by product / category / customer / cashier, sales returns, top sellers and slow movers, stock valuation, purchases and purchase returns, supplier balances, customer balances, service jobs and technician performance, money in and out by payment method, expenses, the **closing summary** of a day, and **profit**.
* Pick the **period** (a quick choice or your own dates) and the filters the report offers, then *Show report*. On a long report a **find box** narrows the rows as you type.
* **Print** opens a clean A4 page. **PDF, Excel and CSV** (for people allowed to export) download a file with exactly the same figures; Excel and CSV open as real numbers you can add up.
* **Cost and profit columns** appear only for people allowed to see them; the same report, printed or exported by someone without that permission, simply does not contain them.
* **Profit** shows the whole calculation line by line: product sales, returns, **service revenue (charges and parts)**, the cost of goods and of the parts used, gross profit, then expenses, stock lost, parts written off and the difference on goods sent back to suppliers, and net profit; below it the same by day, week, month or year.
* **Closing summary:** the day in numbers (invoices, returns, jobs, purchases, money by payment method, profit). To count the drawer and keep the count on record, use **Money → Cash & bank → Close the day** (next section).

## 9a. Cash & bank (Phase 11)
**Money → Cash & bank** shows where the shop's money is: the **Cash drawer**, the **Bank account** and each wallet, with what each holds now. Managers and administrators see it; cashiers and technicians do not.

* **Where the figures come from.** Every sale, customer payment, refund, supplier payment and expense lands in the account of its payment method (Cash → Cash drawer, Bank Transfer / Card / Cheque → Bank account, Easypaisa and JazzCash → their own). Nothing is typed twice. A cancelled document disappears from the balance too.
* **The book of an account.** Click an account, choose the dates: you see what was brought forward, every movement with its document number (click it to open the document), money in, money out and the balance after each line. **Print** gives an A4 page.
* **Move money.** Use this for money that moved without a sale, a purchase or an expense:
  * *Transfer*: the day's cash taken to the bank, or money drawn from the bank for the drawer. Write the deposit slip number in *Reference*.
  * *Owner took money out* / *Owner put money in*: your own money. It is not an expense or a sale, so profit does not change.
  * Cash cannot leave the drawer if the book says it is not there. If there really is more cash, close the day first so the book is brought to the count.
* **Close the day** (every evening). The screen shows what the drawer held this morning, what came in and went out today, and what **should** be there. Type how many notes of each kind you have (5000, 1000, 500, 100, 50, 20, 10) and the coins as an amount, or just type the total. You see at once whether the count is **exact, short or over**. If it differs you must write what explains it. The difference is recorded with your name, the book is set to what you counted, and tomorrow starts from there. Print the closing and sign it.
* **A mistake.** An entry or a closing is never deleted: open it and **cancel** it with a reason (it asks for your password). Only the latest closing of a drawer can be cancelled; a short / over entry is cancelled by cancelling its closing.
* **The reminder.** If a drawer took or paid cash on an earlier day and has not been counted since, a yellow line on the dashboard and on the till says so. Managers get a *Close the day* link; cashiers are asked to tell the manager. Selling is never stopped.
* **Cash short or over and profit.** What the counts found missing or extra is a line in the profit report ("Cash short or over at day closing"). It counts in net profit only.
* **One drawer per counter (administrator).** *Accounts*: add a cash account for each counter ("Counter 2 drawer"), then under *One drawer per counter* choose it for the person who works there. From then on the cash that person takes, refunds or pays out lands in their drawer; everybody else's goes to the main drawer. Each drawer is counted and closed on its own. To empty a counter drawer into the main drawer or the bank, use *Move money → Transfer*. A change applies from now on; what was already taken stays where it landed.
* **Bank statements.** When the bank or wallet statement arrives: *Bank statements → Match a new statement*, choose the account, the last day the statement covers and the closing balance printed on it. Tick every line that is on the statement; the box "Still to find" shows what is missing. A bank charge or interest that is on the statement but not in the list is recorded first (an expense paid by a method of that account, or an entry), then ticked. When nothing is left to find, press **Close the statement**. Lines not on it yet (a cheque not cleared) stay open for the next statement, which starts from this one's closing balance. After closing, entries for that account cannot be dated inside the statement.
* **Setting up (administrator), once.** *Accounts*: rename the accounts, add your real bank accounts, and check **where each payment method pays into**. A change applies from now on (money a method took while it had no account at all goes to the account you choose). Then enter the **opening balance** of each account: count the drawer and read the bank and wallet balances on the day you start. If a payment method has no account, the Cash & bank page says so in a yellow bar: its money is in no balance until you choose one.
## 10. Administration

### Users
*Administration → Users.* Click **New user**, fill in the name, a username (letters, numbers, dot, dash or underscore; it cannot be changed later), choose the role and type a temporary password. Tell the person that password; they must replace it at first login.

- **Disable** a user instead of deleting them (untick *Account is active*). They are signed out at once and cannot log in. Their history stays.
- **Reset password** (on the user's page): type a new temporary password. They are signed out everywhere and must choose their own.
- You cannot disable yourself or remove your own Admin role, and the system always keeps at least one active administrator.
- Only an administrator can create or change another administrator.

### Roles & permissions
*Administration → Roles & permissions.* A role is a bundle of permissions. The four built-in roles are:

| Role | Meant for |
|---|---|
| Admin | Everything. Cannot be changed |
| Manager | Day-to-day running: stock, purchases, reports, services, **cost and profit** |
| Cashier | The POS, customers, payments, repair intake. **No cost or profit** |
| Technician | Their own repair jobs and the parts used. **No cost or profit** |

Click a role to tick or untick permissions. Permissions marked *cost / profit* show purchase prices and profit: give them only to people you trust with those numbers. You can also create your own roles (for example "Supervisor"). Changes take effect the next time that person opens a page. Every change is recorded in the audit log.

### Settings
*Administration → Settings.*
- **Shop**: name, address, phone, WhatsApp, email, NTN and your logo (shown in the menu, on the sign-in page and on receipts). Until you upload one, the program shows a built-in "MR" mark drawn to look like the shop logo; **upload your own logo file here and it replaces it everywhere**.
- **Currency**: PKR and "Rs." by default.
- **Sales tax**: *off* because the shop is not registered. When it is, tick *Charge sales tax*, enter the rate and label (for example GST 18%). No technician is needed.
- **Sales**: the largest discount a cashier can give without a manager, how long a sale can be voided, store credit, rounding.
- **Inventory**: the default low-stock level, and whether selling below zero stock is allowed (off).
- **Product pictures**: the width and height of pictures in the products list, at the till and on the product page.
- **Printing**: printer name and model (for your reference), paper width (58 / 72 / 80 mm), margins, font size, number of copies, and whether receipts print automatically. Receipts print through the browser to the Windows default printer of each counter PC.
- **Barcode labels**: label size, what is printed on a label, and the font, font style and text sizes.
- **Receipt text**: extra header, footer message, whether each product's **brand and model** and its **description** are printed on the bill (both on at first; switch the description off if you keep private notes in it), and the terms printed on repair slips. Every printed receipt, invoice, slip, quotation and statement also ends with the fixed line "Software Designed and Developed by Engr. Syed Intissar Mehdi · Contact No 0319-0855540"; it is part of the program, not a setting, so it cannot be changed or removed here.
- **Security**: minimum password length, automatic logout time, and an optional list of allowed computers (the system will not let you lock yourself out).
- **Document numbers**: the prefix and number of digits for invoices, job cards, receipts and so on. Numbers are never reused.

### Backups
*Administration → Backups.* This is the most important screen in the system.

- **Backup Now** makes a copy of all your data and uploaded files. Selling continues while it runs. Do it before anything risky.
- A green message means backups are healthy. Red or amber messages say exactly what to fix. A red dot next to *Backups* in the menu means something needs attention today.
- **Second copy**: add a USB drive or another PC. Without one, a broken disk or a stolen PC loses everything. If the drive is unplugged, the copy waits and is sent automatically when it is back. Rotate two USB drives and keep one at home.
- **Test restore** on a backup proves it can really be restored. The system also does this by itself every week.
- **Download** a backup (asks for your password). **Protect** a backup (for example before year-end) so it is never deleted automatically.
- **Schedule, retention and encryption**: the daily time (default 21:00), how many daily, weekly and monthly copies to keep (7, 4 and 6), and optional AES-256 encryption. If you turn encryption on, **write the backup password down and keep it away from the shop**: without it the backups cannot be opened.
- If the PC is switched off at the scheduled time, the backup runs as soon as it is next on.

### Restoring a backup (administrators only)
Restoring replaces **all** current data with the data from the backup. It is done on the server PC, not from the web page, so it cannot happen by accident. The computer person opens a terminal and runs `php artisan pos:backup:restore --id=<number>`. It asks for an administrator login and a typed confirmation, checks the backup first, saves a safety copy of today's data, and puts everything back automatically if anything goes wrong. Everyone is logged out afterwards. Afterwards, re-enter any sales made after the backup from your paper receipts.

### Audit log
*Administration → Audit log.* A permanent record of important actions: logins (and failed attempts), user and role changes, settings changes, backups and restores. Entries cannot be edited or deleted. *Verify integrity* checks that nothing was tampered with. Filter by date, person, area or text.

### The dashboard "System checks" card (administrators)
Shows whether the computer has everything it needs: PHP features, the database version, matching clocks, writable folders and the backup tools. If something says FAIL, tell your computer person; it names the exact fix.

## 11. Daily / weekly checklists
- **Every morning:** look at the dashboard. If there is a red or amber backup message, open *Backups* and read it.
- **Every evening:** Cash & bank → *Close the day*: count the drawer, explain any difference, print and sign. Record the bank deposit as a transfer when it is made.
- **Every week:** swap the USB backup drive (take the newer one home). Confirm the second copy shows as *success*.
- **After any change to the computer or network:** run *Backup Now* and then *Test restore*.

### Return period, restocking fee, exchange and supplier credit (Phase 8b)
* **Return period.** Goods can be taken back within **7 days** of the invoice (the Administrator can change this in Settings → Sales; 0 means no limit). After that the return page says so; a manager can still allow it by writing the **reason** (it is recorded on the return and in the audit log). Someone without that right is told to ask a manager.
* **Restocking fee.** Off by default. When the Administrator switches it on (Settings → Sales) a percentage of the goods' value (without tax) is kept by the shop; the return page shows it and lets you **waive** it. The customer is credited the value less the fee.
* **Exchange.** On an invoice press *Return items*, then **Exchange for other items instead**. Choose what comes back, search the new items, and settle: a named customer's credit from the return pays for the new items (they pay only the difference, or keep what is left as store credit), or choose to hand the returned money back and charge the new items in full (the walk-in customer is always settled this way; the screen shows the net amount to collect or hand back). **It is one step: if anything fails, nothing at all is recorded.** Both receipts print; the two documents show each other. To undo an exchange, cancel the new invoice first, then the return.
* **Supplier credit.** When goods go back to a supplier for a bill that is already paid, the credit stays with the supplier. On the supplier's page (or on a bill) press **Use supplier credit**: it is taken off the open bills, oldest first, and **cannot be used twice**. Every use is listed; a manager can take one back (password and reason). A bill with credit used on it, or a return whose credit was used, cannot be cancelled until the use is taken back.
* **Rounding.** If you round invoice totals, the difference is shown on its own line in the profit report and counts in **net** profit only.

### Recovery Kit and bringing a backup from elsewhere (Phase 9)
On **Backups** (administrator): **Recovery Kit (print)** opens one page with everything needed to rebuild the system on a new PC, including the application key, so it asks for your password and the printed copy must be kept somewhere safe, away from this PC. If backups are encrypted, write the backup password on the line by hand. **Bring a backup file…** checks a .zip from a USB drive or the old PC and keeps it with the other backups; restoring is then done from the command line as the Recovery Kit explains.