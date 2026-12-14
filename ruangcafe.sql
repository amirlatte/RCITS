-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 14, 2026 at 05:19 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `ruangcafe`
--

-- --------------------------------------------------------

--
-- Table structure for table `accesslog`
--

CREATE TABLE `accesslog` (
  `LogID` int(11) NOT NULL,
  `UserID` int(11) DEFAULT NULL,
  `UserName` varchar(100) NOT NULL,
  `PageName` varchar(100) NOT NULL,
  `AttemptTime` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `accesslog`
--

INSERT INTO `accesslog` (`LogID`, `UserID`, `UserName`, `PageName`, `AttemptTime`) VALUES
(1, 2, 'Khai', 'AddSupplier.php', '2026-12-14 17:18:45'),
(2, 2, 'Khai', 'EditSupplier.php', '2026-12-14 17:20:35'),
(3, 2, 'Khai', 'AddPurchaseOrder.php', '2026-12-14 17:21:11');

-- --------------------------------------------------------

--
-- Table structure for table `category`
--

CREATE TABLE `category` (
  `CategoryID` int(11) NOT NULL,
  `CategoryName` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `category`
--

INSERT INTO `category` (`CategoryID`, `CategoryName`) VALUES
(5, 'Beverage'),
(6, 'Dairy'),
(3, 'Food'),
(8, 'Frozen'),
(1, 'Ingredient'),
(2, 'Packaging'),
(7, 'Sauce & Topping'),
(4, 'Supplies');

-- --------------------------------------------------------

--
-- Table structure for table `item`
--

CREATE TABLE `item` (
  `ItemID` int(11) NOT NULL,
  `ItemName` varchar(100) NOT NULL,
  `CategoryID` int(11) NOT NULL,
  `ItemUnit` varchar(20) NOT NULL,
  `ItemQuantity` decimal(10,2) NOT NULL DEFAULT 0.00,
  `ItemMinStock` decimal(10,2) NOT NULL DEFAULT 0.00,
  `ItemCost` decimal(10,2) NOT NULL DEFAULT 0.00,
  `ItemExpiry` date DEFAULT NULL,
  `SupplierID` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `item`
--

INSERT INTO `item` (`ItemID`, `ItemName`, `CategoryID`, `ItemUnit`, `ItemQuantity`, `ItemMinStock`, `ItemCost`, `ItemExpiry`, `SupplierID`) VALUES
(1, 'Espresso Coffee Beans', 5, 'kg', 6.00, 2.00, 68.00, '2027-03-31', 1),
(2, 'Matcha Powder', 5, 'kg', 0.80, 1.00, 185.00, '2027-02-28', 1),
(3, 'Chocolate Powder', 5, 'kg', 4.00, 1.00, 32.00, '2027-05-31', 1),
(4, 'Tea Bags - Earl Grey', 5, 'box', 3.00, 1.00, 14.00, '2027-08-31', 1),
(5, 'Tea Bags - English Breakfast', 5, 'box', 3.00, 1.00, 14.00, '2027-08-31', 1),
(6, 'Tea Bags - Jasmine', 5, 'box', 2.00, 1.00, 12.00, '2027-08-31', 1),
(7, 'Tea Bags - Peach', 5, 'box', 2.00, 1.00, 15.00, '2027-08-31', 1),
(8, 'Tea Bags - Lemon', 5, 'box', 1.00, 1.00, 15.00, '2027-08-31', 1),
(9, 'Tea Bags - Passion Fruit', 5, 'box', 2.00, 1.00, 15.00, '2027-08-31', 1),
(10, 'Vanilla Syrup', 7, 'bottle', 10.00, 2.00, 25.00, '2027-06-30', 1),
(11, 'Caramel Syrup', 7, 'bottle', 3.00, 2.00, 25.00, '2027-06-30', 1),
(12, 'Hazelnut Syrup', 7, 'bottle', 2.00, 2.00, 25.00, '2027-06-30', 1),
(13, 'Buttercream Syrup', 7, 'bottle', 2.00, 1.00, 28.00, '2027-06-30', 1),
(14, 'Strawberry Fruit Syrup', 7, 'bottle', 2.00, 1.00, 22.00, '2027-05-31', 1),
(15, 'Mango Fruit Syrup', 7, 'bottle', 2.00, 1.00, 22.00, '2027-05-31', 1),
(16, 'Peach Fruit Syrup', 7, 'bottle', 2.00, 1.00, 22.00, '2027-05-31', 1),
(17, 'Passion Fruit Syrup', 7, 'bottle', 2.00, 1.00, 22.00, '2027-05-31', 1),
(18, 'Green Apple Syrup', 7, 'bottle', 1.00, 1.00, 22.00, '2027-05-31', 1),
(19, 'Chocolate Sauce', 7, 'bottle', 3.00, 1.00, 18.00, '2027-04-30', 1),
(20, 'Full Cream Milk', 6, 'L', 43.00, 5.00, 7.50, '2026-12-18', 2),
(21, 'Oat Milk', 6, 'L', 6.00, 3.00, 12.90, '2027-03-15', 2),
(22, 'Whipping Cream', 6, 'L', 3.00, 2.00, 16.50, '2026-12-20', 2),
(23, 'Sweetened Condensed Milk', 6, 'can', 12.00, 6.00, 4.20, '2027-09-30', 2),
(24, 'Mozzarella Cheese', 6, 'kg', 2.50, 2.00, 38.00, '2027-01-15', 2),
(25, 'Cheddar Cheese Slice', 6, 'pcs', 80.00, 40.00, 0.45, '2027-02-10', 2),
(26, 'Grated Cheddar Cheese', 6, 'kg', 1.50, 1.00, 42.00, '2027-01-20', 2),
(27, 'Parmesan Cheese', 6, 'kg', 1.50, 0.50, 85.00, '2027-03-31', 2),
(28, 'Coconut Ice Cream', 6, 'L', 10.00, 5.00, 18.00, '2027-04-30', 2),
(29, 'Margarine', 6, 'kg', 2.00, 1.00, 9.50, '2027-05-31', 2),
(30, 'Chicken Tenderloin', 8, 'kg', 15.00, 8.00, 19.50, '2026-12-28', 3),
(31, 'Chicken Thigh Boneless', 8, 'kg', 10.00, 6.00, 16.80, '2026-12-28', 3),
(32, 'Chicken Breast Fillet', 8, 'kg', 8.00, 5.00, 17.50, '2026-12-28', 3),
(33, 'Beef Bacon', 8, 'kg', 3.00, 2.00, 45.00, '2027-01-31', 3),
(34, 'Prawns (Peeled)', 8, 'kg', 2.00, 2.00, 38.00, '2027-01-31', 3),
(35, 'Chicken Nuggets', 8, 'kg', 5.00, 2.00, 22.00, '2027-03-31', 3),
(36, 'Frozen Shoestring Fries', 8, 'kg', 25.00, 10.00, 9.80, '2027-06-30', 3),
(37, 'Frozen Sweet Potato Fries', 8, 'kg', 4.00, 3.00, 16.50, '2027-06-30', 3),
(38, 'Eggs (Grade A)', 1, 'pcs', 90.00, 60.00, 0.45, '2026-12-30', 3),
(39, 'Spaghetti', 1, 'kg', 10.00, 4.00, 6.50, '2027-10-31', 4),
(40, 'All-Purpose Flour', 1, 'kg', 20.00, 10.00, 3.20, '2027-06-30', 4),
(41, 'Waffle Mix', 1, 'kg', 5.00, 3.00, 12.00, '2027-04-30', 4),
(42, 'Cooking Oil', 1, 'L', 34.00, 17.00, 6.80, '2027-08-31', 4),
(43, 'Garlic', 1, 'kg', 2.00, 1.00, 9.00, '2026-12-24', 4),
(44, 'Lettuce', 1, 'kg', 1.00, 1.00, 8.00, '2026-12-17', 4),
(45, 'Banana (Pisang)', 1, 'kg', 6.00, 4.00, 5.50, '2026-12-17', 4),
(46, 'Burger Bun (Sesame)', 3, 'pcs', 60.00, 30.00, 0.80, '2026-12-19', 4),
(47, 'Spring Roll Pastry', 3, 'pack', 4.00, 2.00, 6.50, '2027-02-28', 4),
(48, 'Mayonnaise', 7, 'kg', 4.00, 2.00, 14.00, '2027-03-31', 4),
(49, 'Hot Chili Sauce', 7, 'kg', 3.00, 2.00, 10.50, '2027-05-31', 4),
(50, 'Cheese Sauce', 7, 'kg', 3.00, 2.00, 18.00, '2027-02-28', 4),
(51, 'Nashville Hot Spice Mix', 7, 'kg', 1.00, 1.00, 28.00, '2027-06-30', 4),
(52, 'Honey Mustard Sauce', 7, 'kg', 1.50, 1.00, 22.00, '2027-04-30', 4),
(53, 'Soy Garlic Sauce', 7, 'kg', 1.50, 1.00, 19.00, '2027-04-30', 4),
(54, 'Korean Spicy Sauce', 7, 'kg', 1.00, 1.00, 24.00, '2027-04-30', 4),
(55, 'Black Pepper Sauce', 7, 'kg', 2.00, 1.00, 16.00, '2027-04-30', 4),
(56, 'BBQ Seasoning Powder', 7, 'kg', 1.00, 0.50, 20.00, '2027-06-30', 4),
(57, 'Chocolate Spread', 7, 'jar', 4.00, 2.00, 15.00, '2027-05-31', 4),
(58, 'Peanut Butter', 7, 'jar', 2.00, 1.00, 12.00, '2027-05-31', 4),
(59, 'Strawberry Jam', 7, 'jar', 2.00, 1.00, 9.50, '2027-05-31', 4),
(60, 'Kaya', 7, 'jar', 2.00, 1.00, 8.50, '2027-02-28', 4),
(61, 'White Chocolate Spread', 7, 'jar', 2.00, 1.00, 18.00, '2027-05-31', 4),
(62, 'Oreo Crumbs', 7, 'kg', 2.00, 1.00, 24.00, '2027-05-31', 4),
(63, 'Biscoff Crumbs', 7, 'kg', 1.00, 1.00, 36.00, '2027-05-31', 4),
(64, 'Red Velvet Crumbs', 7, 'kg', 1.00, 1.00, 30.00, '2027-05-31', 4),
(65, 'Plastic Cup 16oz (Cold)', 2, 'pcs', 500.00, 200.00, 0.25, NULL, 5),
(66, 'Paper Cup 12oz (Hot)', 2, 'pcs', 250.00, 100.00, 0.35, NULL, 5),
(67, 'Dome Lid', 2, 'pcs', 300.00, 100.00, 0.12, NULL, 5),
(68, 'Flat Lid', 2, 'pcs', 400.00, 150.00, 0.08, NULL, 5),
(69, 'Straw', 2, 'pcs', 800.00, 300.00, 0.03, NULL, 5),
(70, 'Paper Food Tray', 2, 'pcs', 300.00, 150.00, 0.30, NULL, 5),
(71, 'Takeaway Food Box', 2, 'pcs', 200.00, 100.00, 0.55, NULL, 5),
(72, 'Sauce Cup 1oz with Lid', 2, 'pcs', 600.00, 200.00, 0.10, NULL, 5),
(73, 'Burger Wrapper Paper', 2, 'pcs', 300.00, 150.00, 0.06, NULL, 5),
(74, 'Affogato Cup 8oz', 2, 'pcs', 150.00, 80.00, 0.30, NULL, 5),
(75, 'Paper Napkins', 4, 'pack', 20.00, 10.00, 3.50, NULL, 5),
(76, 'Food Gloves', 4, 'box', 3.00, 2.00, 12.00, NULL, 5);

-- --------------------------------------------------------

--
-- Table structure for table `purchaseorder`
--

CREATE TABLE `purchaseorder` (
  `POID` int(11) NOT NULL,
  `SupplierID` int(11) NOT NULL,
  `PODate` date NOT NULL,
  `POStatus` enum('pending','received','cancelled') NOT NULL DEFAULT 'pending',
  `UserID` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `purchaseorder`
--

INSERT INTO `purchaseorder` (`POID`, `SupplierID`, `PODate`, `POStatus`, `UserID`) VALUES
(1, 1, '2026-11-20', 'received', 1),
(2, 2, '2026-11-25', 'received', 1),
(3, 3, '2026-12-01', 'received', 1),
(4, 1, '2026-12-05', 'cancelled', 1),
(5, 1, '2026-12-10', 'pending', 1),
(6, 2, '2026-12-11', 'received', 1),
(7, 4, '2026-12-11', 'pending', 1),
(8, 5, '2026-12-12', 'pending', 1),
(9, 1, '2026-12-14', 'received', 1),
(10, 1, '2026-12-14', 'received', 1),
(11, 1, '2026-12-14', 'received', 1),
(13, 1, '2026-12-14', 'pending', 1);

-- --------------------------------------------------------

--
-- Table structure for table `purchaseorderitem`
--

CREATE TABLE `purchaseorderitem` (
  `POItemID` int(11) NOT NULL,
  `POID` int(11) NOT NULL,
  `ItemID` int(11) NOT NULL,
  `Quantity` decimal(10,2) NOT NULL,
  `UnitCost` decimal(10,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `purchaseorderitem`
--

INSERT INTO `purchaseorderitem` (`POItemID`, `POID`, `ItemID`, `Quantity`, `UnitCost`) VALUES
(1, 1, 1, 5.00, 68.00),
(2, 1, 11, 2.00, 25.00),
(3, 1, 10, 2.00, 25.00),
(4, 2, 20, 20.00, 7.50),
(5, 2, 22, 4.00, 16.50),
(6, 2, 24, 2.00, 38.00),
(7, 3, 30, 10.00, 19.50),
(8, 3, 31, 8.00, 16.80),
(9, 3, 36, 20.00, 9.80),
(10, 4, 2, 1.00, 185.00),
(11, 5, 2, 2.00, 185.00),
(12, 5, 10, 4.00, 25.00),
(13, 5, 12, 3.00, 25.00),
(14, 6, 20, 20.00, 7.50),
(15, 6, 27, 1.00, 85.00),
(16, 7, 44, 3.00, 8.00),
(17, 7, 45, 10.00, 5.50),
(18, 7, 51, 2.00, 28.00),
(19, 7, 63, 2.00, 36.00),
(20, 8, 66, 500.00, 0.35),
(21, 8, 72, 500.00, 0.10),
(22, 9, 10, 4.00, 25.00),
(23, 9, 20, 10.00, 7.50),
(24, 10, 10, 1.00, 25.00),
(25, 10, 20, 1.00, 7.50),
(26, 11, 10, 4.00, 25.00),
(27, 11, 20, 10.00, 7.50),
(28, 11, 66, 200.00, 0.35),
(31, 13, 10, 1.00, 25.00),
(32, 13, 20, 1.00, 7.50);

-- --------------------------------------------------------

--
-- Table structure for table `stockmovement`
--

CREATE TABLE `stockmovement` (
  `MovementID` int(11) NOT NULL,
  `ItemID` int(11) NOT NULL,
  `MovementType` enum('IN','OUT','WASTAGE','ADJUSTMENT') NOT NULL,
  `Quantity` decimal(10,2) NOT NULL,
  `MovementDate` datetime NOT NULL DEFAULT current_timestamp(),
  `MovementNote` varchar(255) DEFAULT NULL,
  `UserID` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `stockmovement`
--

INSERT INTO `stockmovement` (`MovementID`, `ItemID`, `MovementType`, `Quantity`, `MovementDate`, `MovementNote`, `UserID`) VALUES
(1, 1, 'IN', 5.00, '2026-11-20 10:00:00', 'Received from PO-0001', 1),
(2, 11, 'IN', 2.00, '2026-11-20 10:00:00', 'Received from PO-0001', 1),
(3, 10, 'IN', 2.00, '2026-11-20 10:00:00', 'Received from PO-0001', 1),
(4, 20, 'IN', 20.00, '2026-11-25 10:00:00', 'Received from PO-0002', 1),
(5, 22, 'IN', 4.00, '2026-11-25 10:00:00', 'Received from PO-0002', 1),
(6, 24, 'IN', 2.00, '2026-11-25 10:00:00', 'Received from PO-0002', 1),
(7, 30, 'IN', 10.00, '2026-12-01 10:00:00', 'Received from PO-0003', 1),
(8, 31, 'IN', 8.00, '2026-12-01 10:00:00', 'Received from PO-0003', 1),
(9, 36, 'IN', 20.00, '2026-12-01 10:00:00', 'Received from PO-0003', 1),
(10, 10, 'IN', 4.00, '2026-12-14 16:25:17', 'Received from PO-0009', 2),
(11, 20, 'IN', 10.00, '2026-12-14 16:25:17', 'Received from PO-0009', 2),
(13, 10, 'IN', 1.00, '2026-12-14 16:47:40', 'Received from PO-0010', 2),
(14, 20, 'IN', 1.00, '2026-12-14 16:47:40', 'Received from PO-0010', 2),
(15, 10, 'IN', 4.00, '2026-12-14 17:44:14', 'Received from PO-0011', 2),
(16, 20, 'IN', 10.00, '2026-12-14 17:44:14', 'Received from PO-0011', 2),
(17, 66, 'IN', 200.00, '2026-12-14 17:44:14', 'Received from PO-0011', 2),
(18, 20, 'IN', 20.00, '2026-12-14 17:50:10', 'Received from PO-0006', 2),
(19, 27, 'IN', 1.00, '2026-12-14 17:50:10', 'Received from PO-0006', 2);

-- --------------------------------------------------------

--
-- Table structure for table `supplier`
--

CREATE TABLE `supplier` (
  `SupplierID` int(11) NOT NULL,
  `SupplierName` varchar(100) NOT NULL,
  `SupplierPhone` varchar(20) DEFAULT NULL,
  `SupplierEmail` varchar(100) DEFAULT NULL,
  `SupplierAddress` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `supplier`
--

INSERT INTO `supplier` (`SupplierID`, `SupplierName`, `SupplierPhone`, `SupplierEmail`, `SupplierAddress`) VALUES
(1, 'Syarikat Wan Zainal Coffee Trading', '09-748 3456', 'wanzainal.coffee@gmail.com', 'Jalan Hamzah, Kota Bharu, Kelantan'),
(2, 'Hafiz Dairy Supply Enterprise', '09-765 2210', 'hafizdairy.kb@gmail.com', 'Jalan Pengkalan Chepa, Kota Bharu, Kelantan'),
(3, 'Che Mat Poultry Trading', '012-934 5567', 'chemat.poultry@gmail.com', 'Pasar Borong Wakaf Che Yeh, Kota Bharu, Kelantan'),
(4, 'Borong Hj. Yusof Sdn Bhd', '09-744 1290', 'borong.hjyusof@gmail.com', 'Jalan Sultan Yahya Petra, Kota Bharu, Kelantan'),
(5, 'Kelantan Pack & Supply Enterprise', '09-773 8899', 'kelantanpack@gmail.com', 'Kawasan Perindustrian Pengkalan Chepa, Kelantan'),
(6, 'Kedai Runcit Ali Mamat', '011-2345 6789', NULL, 'Tanah Merah, Kelantan');

-- --------------------------------------------------------

--
-- Table structure for table `user`
--

CREATE TABLE `user` (
  `UserID` int(11) NOT NULL,
  `UserName` varchar(100) NOT NULL,
  `UserEmail` varchar(100) NOT NULL,
  `UserPassword` varchar(255) NOT NULL,
  `UserRole` enum('admin','staff') NOT NULL DEFAULT 'staff'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user`
--

INSERT INTO `user` (`UserID`, `UserName`, `UserEmail`, `UserPassword`, `UserRole`) VALUES
(1, 'Admin', 'admin@gmail.com', '$2y$12$QiuAQHSFKwRhku1vQvjeVebQj/5DBjfI/eQo5EEVMgvEpjpoyExlW', 'admin'),
(2, 'Khai', 'khai@gmail.com', '$2y$10$jb0/zJQaxU7mfgfmb18hluHhrWWYWu49oRFKQVZjzt3mgMql3RBFe', 'staff');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `accesslog`
--
ALTER TABLE `accesslog`
  ADD PRIMARY KEY (`LogID`),
  ADD KEY `UserID` (`UserID`),
  ADD KEY `AttemptTime` (`AttemptTime`);

--
-- Indexes for table `category`
--
ALTER TABLE `category`
  ADD PRIMARY KEY (`CategoryID`),
  ADD UNIQUE KEY `CategoryName` (`CategoryName`);

--
-- Indexes for table `item`
--
ALTER TABLE `item`
  ADD PRIMARY KEY (`ItemID`),
  ADD KEY `CategoryID` (`CategoryID`),
  ADD KEY `SupplierID` (`SupplierID`);

--
-- Indexes for table `purchaseorder`
--
ALTER TABLE `purchaseorder`
  ADD PRIMARY KEY (`POID`),
  ADD KEY `SupplierID` (`SupplierID`),
  ADD KEY `UserID` (`UserID`);

--
-- Indexes for table `purchaseorderitem`
--
ALTER TABLE `purchaseorderitem`
  ADD PRIMARY KEY (`POItemID`),
  ADD KEY `POID` (`POID`),
  ADD KEY `ItemID` (`ItemID`);

--
-- Indexes for table `stockmovement`
--
ALTER TABLE `stockmovement`
  ADD PRIMARY KEY (`MovementID`),
  ADD KEY `ItemID` (`ItemID`),
  ADD KEY `UserID` (`UserID`);

--
-- Indexes for table `supplier`
--
ALTER TABLE `supplier`
  ADD PRIMARY KEY (`SupplierID`);

--
-- Indexes for table `user`
--
ALTER TABLE `user`
  ADD PRIMARY KEY (`UserID`),
  ADD UNIQUE KEY `UserEmail` (`UserEmail`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `accesslog`
--
ALTER TABLE `accesslog`
  MODIFY `LogID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `category`
--
ALTER TABLE `category`
  MODIFY `CategoryID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `item`
--
ALTER TABLE `item`
  MODIFY `ItemID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=77;

--
-- AUTO_INCREMENT for table `purchaseorder`
--
ALTER TABLE `purchaseorder`
  MODIFY `POID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `purchaseorderitem`
--
ALTER TABLE `purchaseorderitem`
  MODIFY `POItemID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=33;

--
-- AUTO_INCREMENT for table `stockmovement`
--
ALTER TABLE `stockmovement`
  MODIFY `MovementID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `supplier`
--
ALTER TABLE `supplier`
  MODIFY `SupplierID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `user`
--
ALTER TABLE `user`
  MODIFY `UserID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `accesslog`
--
ALTER TABLE `accesslog`
  ADD CONSTRAINT `accesslog_ibfk_1` FOREIGN KEY (`UserID`) REFERENCES `user` (`UserID`) ON DELETE SET NULL;

--
-- Constraints for table `item`
--
ALTER TABLE `item`
  ADD CONSTRAINT `item_ibfk_1` FOREIGN KEY (`CategoryID`) REFERENCES `category` (`CategoryID`),
  ADD CONSTRAINT `item_ibfk_2` FOREIGN KEY (`SupplierID`) REFERENCES `supplier` (`SupplierID`);

--
-- Constraints for table `purchaseorder`
--
ALTER TABLE `purchaseorder`
  ADD CONSTRAINT `purchaseorder_ibfk_1` FOREIGN KEY (`SupplierID`) REFERENCES `supplier` (`SupplierID`),
  ADD CONSTRAINT `purchaseorder_ibfk_2` FOREIGN KEY (`UserID`) REFERENCES `user` (`UserID`);

--
-- Constraints for table `purchaseorderitem`
--
ALTER TABLE `purchaseorderitem`
  ADD CONSTRAINT `purchaseorderitem_ibfk_1` FOREIGN KEY (`POID`) REFERENCES `purchaseorder` (`POID`),
  ADD CONSTRAINT `purchaseorderitem_ibfk_2` FOREIGN KEY (`ItemID`) REFERENCES `item` (`ItemID`);

--
-- Constraints for table `stockmovement`
--
ALTER TABLE `stockmovement`
  ADD CONSTRAINT `stockmovement_ibfk_1` FOREIGN KEY (`ItemID`) REFERENCES `item` (`ItemID`),
  ADD CONSTRAINT `stockmovement_ibfk_2` FOREIGN KEY (`UserID`) REFERENCES `user` (`UserID`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
