<!DOCTYPE html>
<html>
<head>
    <title>Page Title</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background-color: #f5f5f5;
            font-family: 'Roboto', sans-serif;
            margin: 0;
            padding: 0;
            min-height: 100vh;
        }
        .header {
            background-color: #1f2d3d;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 20px;
            position: fixed;
            width: 100%;
            box-sizing: border-box;
            height: 90px;
            z-index: 1000;
            top: 0;
        }
        .header-left {
            display: flex;
            align-items: center;
            gap: 20px;
            padding: 0 35px;
        }
        .header-right {
            display: flex;
            align-items: center;
            gap: 20px;
            padding-right: 20px;
        }
        .Logo img {
            height: 60px;
            width: auto;
        }
        .Logo span {
            color: white;
            font-size: 1.3rem;
            font-weight: 600;
        }
        .navlink {
            color: white;
            text-decoration: none;
            font-size: 1rem;
            padding: 8px 14px;
            border-radius: 6px;
        }
        .navlink:hover {
            background: #34495e;
        }
        .sidebar {
            background-color: #243447;
            position: fixed;
            top: 90px;
            left: 0;
            width: 250px;
            height: calc(100vh - 90px);
            padding: 20px 0;
            box-sizing: border-box;
            overflow-y: auto;
        }
        .sidebar-title {
            color: #8fa3b8;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
            padding: 15px 25px 8px 25px;
        }
        .sidebar a {
            display: flex;
            align-items: center;
            gap: 12px;
            color: white;
            text-decoration: none;
            font-size: 0.98rem;
            padding: 12px 25px;
            border-left: 4px solid transparent;
        }
        .sidebar a:hover {
            background: #34495e;
        }
        .sidebar a.active {
            background: #34495e;
            border-left: 4px solid #1abc9c;
        }
        .maincontent {
            margin-left: 250px;
            margin-top: 90px;
            padding: 30px;
        }
        .contentbox {
            max-width: 1000px;
            margin: 0 auto;
            padding: 30px 20px;
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.08);
        }
        h1 {
            font-size: 1.5rem;
            font-weight: 600;
            color: #222;
            margin-bottom: 28px;
            text-align: center;
        }
        .datalist {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        .datalist th, .datalist td {
            padding: 12px 16px;
            border-bottom: 1px solid #eee;
            text-align: left;
        }
        .datalist th {
            background: #f7f7f7;
            font-weight: 600;
        }
        .forminput {
            width: 100%;
            padding: 10px 12px;
            margin-bottom: 18px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 0.97rem;
            box-sizing: border-box;
        }
        .addbutton {
            padding: 7px 14px;
            background: #1abc9c;
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 0.98rem;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            transition: background 0.2s;
        }
        .addbutton:hover {
            background: #16a085;
        }
        .deletebutton {
            padding: 7px 14px;
            background: #e74c3c;
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 0.98rem;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 7px;
        }
        .deletebutton:hover {
            background: #c0392b;
        }
        .backlink {
            display: inline-block;
            margin-top: 20px;
            padding: 10px 20px;
            background: #6c757d;
            color: white;
            border-radius: 6px;
            text-decoration: none;
            font-size: 1rem;
        }
        .backlink:hover {
            background: #5a6268;
        }
        .message {
            padding: 13px 18px;
            border-radius: 5px;
            margin-bottom: 18px;
            font-size: 1rem;
        }
        .message.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .message.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .footer {
            background-color: #1f2d3d;
            color: white;
            text-align: center;
            padding: 15px 0;
            margin-left: 250px;
        }
    </style>
</head>
<body>
    <!-- ===== HEADER (DO NOT CHANGE) ===== -->
    <header class="header">
        <div class="header-left">
            <div class="Logo">
                <span>Ruang Cafe Inventory</span>
            </div>
        </div>
        <div class="header-right">
            <span style="color:white;"><i class="fas fa-user-circle"></i> User Name</span>
            <a href="logout.php" class="navlink"
               onclick="return confirm('Are you sure you want to log out?');">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
    </header>

    <!-- ===== SIDEBAR (DO NOT CHANGE, only move class="active" to the current page) ===== -->
    <aside class="sidebar">
        <div class="sidebar-title">Inventory Item Management</div>
        <a href="ItemList.php" class="active"><i class="fas fa-box"></i> Items</a>
        <a href="StockMovement.php"><i class="fas fa-exchange-alt"></i> Stock Movement</a>

        <div class="sidebar-title">Supplier and Purchase Management</div>
        <a href="SupplierList.php"><i class="fas fa-truck"></i> Suppliers</a>
        <a href="PurchaseOrder.php"><i class="fas fa-file-invoice"></i> Purchase Orders</a>
    </aside>

    <!-- ===== MAIN CONTENT (MEMBER EDITS THIS PART) ===== -->
    <div class="maincontent">
        <div class="contentbox">
            <h1>Page Title</h1>

            <!-- Message examples (delete if not needed) -->
            <div class="message success">Saved successfully.</div>
            <div class="message error">Something went wrong.</div>

            <!-- LIST PAGE: use this -->
            <a href="AddPage.php" class="addbutton"><i class="fas fa-plus"></i> Add</a>
            <table class="datalist">
                <thead>
                    <tr>
                        <th>Column 1</th>
                        <th>Column 2</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>Data 1</td>
                        <td>Data 2</td>
                        <td>
                            <a href="EditPage.php?id=1" class="addbutton"><i class="fas fa-edit"></i> Edit</a>
                            <button type="button" class="deletebutton"><i class="fas fa-trash"></i> Delete</button>
                        </td>
                    </tr>
                </tbody>
            </table>

            <!-- FORM PAGE (add/edit): use this instead of the list above -->
            <!--
            <form method="POST">
                <input type="text" name="field_name" class="forminput" placeholder="Field name" required>
                <select name="field_select" class="forminput" required>
                    <option value="">Select</option>
                </select>
                <button type="submit" class="addbutton"><i class="fas fa-save"></i> Save</button>
            </form>
            <a href="ListPage.php" class="backlink">Back</a>
            -->
        </div>
    </div>

    <!-- ===== FOOTER (DO NOT CHANGE) ===== -->
    <div class="footer">
        <footer>
            <p>&copy; 2026 Ruang Cafe</p>
        </footer>
    </div>
</body>
</html>