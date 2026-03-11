-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Mar 11, 2026 at 05:08 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `carair_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `customer`
--

CREATE TABLE `customer` (
  `Customer_ID` int(11) NOT NULL,
  `FullName` varchar(40) DEFAULT NULL,
  `PhoneNumber` varchar(20) DEFAULT NULL,
  `Email` varchar(40) DEFAULT NULL,
  `Address` varchar(40) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `customer`
--

INSERT INTO `customer` (`Customer_ID`, `FullName`, `PhoneNumber`, `Email`, `Address`) VALUES
(18, 'LEBRON JAMES', '094521352', 'lebron@GMAIL.COM', 'AMERICA'),
(19, 'STEPHEN CURRY', '0942115383', 'stephencurry@gmail.com', 'California'),
(20, 'Arvin Rex Alarcon', '09655555555', 'arvinrexalarcon2@gmail.com', 'tubod');

-- --------------------------------------------------------

--
-- Table structure for table `inventorypart`
--

CREATE TABLE `inventorypart` (
  `Part_ID` int(11) NOT NULL,
  `PartName` varchar(40) DEFAULT NULL,
  `Description` text DEFAULT NULL,
  `QuantityInStock` int(11) DEFAULT NULL,
  `SupplierName` varchar(40) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `inventorypart`
--

INSERT INTO `inventorypart` (`Part_ID`, `PartName`, `Description`, `QuantityInStock`, `SupplierName`) VALUES
(1, 'Compressor', 'A compressor is a mechanical device that increases the pressure of gases (most commonly air) by reducing their volume. It serves as a \"pump\" for gases, drawing in low-pressure gas, compressing it via positive displacement or dynamic action, and discharging it at higher pressure. They are essential in refrigeration (HVAC), industrial processing, and tools.', 298, 'JERIC SEVILLA'),
(8, 'Condenser', 'A condenser is a heat exchanger device that cools hot, high-pressure vapor (refrigerant or steam) and converts it into a liquid by releasing heat to surrounding air or water.', 300, 'JERIC SEVILLA'),
(9, 'Receiver-Dryer/Accumulator', 'Receiver-dryers (high-pressure side) and accumulators (low-pressure side) are critical A/C components that store, filter, and remove moisture from refrigerant to protect the compressor and ensure efficiency', 300, 'JERIC SEVILLA'),
(10, 'Expansion Valve/Orifice Tube', 'Expansion valves and orifice tubes are critical A/C components that drop refrigerant pressure, enabling cooling, and are located before the evaporator', 300, 'JERIC SEVILLA'),
(11, 'Evaporator', 'An evaporator is defined as a crucial unit used to remove volatile solvents, primarily water, from a feed solution to achieve a concentrated solution through boiling, utilizing components such as a heat exchanger, separator, and condenser for effective heat transfer and vapor/liquid separation', 300, 'JERIC SEVILLA'),
(12, 'Blower Motor', 'A blower motor is an electric motor that powers a fan to circulate air throughout an HVAC system or vehicle cabin, playing a critical role in heating, cooling, and ventilation. It consists of a motor, housing, and impeller (fan wheel) that draws air and forces it into ducts.', 300, 'JERIC SEVILLA'),
(13, 'Cabin Air Filte', 'A cabin air filter is a, typically pleated, paper-based component in your vehicle’s HVAC system that cleans the air entering the passenger cabin. It filters out contaminants like pollen, dust, soot, mold, and bugs, providing a cleaner, healthier, and odor-free, environment. Most are located behind the glove box.', 300, 'JERIC SEVILLA'),
(14, 'Air Filter', 'An air filter is a device composed of fibrous, pleated, or porous materials that removes solid particulates like dust, pollen, mold, and bacteria from air passing through it. Used in HVAC systems for air quality and engines for protection, these filters improve performance and protect components from contamination.', 299, 'JERIC SEVILLA');

-- --------------------------------------------------------

--
-- Table structure for table `servicerequests`
--

CREATE TABLE `servicerequests` (
  `SR_ID` int(11) NOT NULL,
  `Customer_ID` int(11) NOT NULL,
  `Vehicle_ID` int(11) NOT NULL,
  `Description` text DEFAULT NULL,
  `AppointmentDate` datetime DEFAULT NULL,
  `Status` varchar(40) DEFAULT NULL,
  `ServiceHistory` text DEFAULT NULL,
  `Part_ID` int(11) DEFAULT NULL,
  `User_ID` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `servicerequests`
--

INSERT INTO `servicerequests` (`SR_ID`, `Customer_ID`, `Vehicle_ID`, `Description`, `AppointmentDate`, `Status`, `ServiceHistory`, `Part_ID`, `User_ID`) VALUES
(5, 18, 6, 'guba ang compressor og Evaporator', '2026-03-11 06:16:00', 'In Progress', 'karon pa nag paayo', 1, 2),
(6, 18, 7, 'compressor ra ang guba', '2026-03-10 10:40:00', 'Completed', 'mana ayo', 1, 2),
(7, 19, 8, 'guba ang Air filter', '2026-03-12 01:51:00', 'Pending', 'wala pa nalihok', 14, 2);

-- --------------------------------------------------------

--
-- Table structure for table `user`
--

CREATE TABLE `user` (
  `User_ID` int(11) NOT NULL,
  `UserName` varchar(40) DEFAULT NULL,
  `Password` varchar(255) DEFAULT NULL,
  `Role` varchar(40) DEFAULT NULL,
  `FullName` varchar(40) DEFAULT NULL,
  `PhoneNumber` varchar(20) DEFAULT NULL,
  `Email` varchar(40) DEFAULT NULL,
  `ServiceRecords` varchar(40) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `user`
--

INSERT INTO `user` (`User_ID`, `UserName`, `Password`, `Role`, `FullName`, `PhoneNumber`, `Email`, `ServiceRecords`) VALUES
(1, 'admin', '$2y$10$e6UJscJqR6J6j90si1Qaz.xUsiV/WlI4vITNCLWJ7sYEdDyV.zBD2', 'Admin', 'Rio Pacteres', NULL, 'pacteres@gmail.com', NULL),
(2, 'staff', '$2y$10$GZl6cCiU5rlWDPr1IMlS3uxOKtxm3URl74S29orb59kxfP/R4FSmu', 'Staff', 'Grace Bucio', '09666666666', 'Bucio@gmail.com', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `vehicle`
--

CREATE TABLE `vehicle` (
  `Vehicle_ID` int(11) NOT NULL,
  `Customer_ID` int(11) NOT NULL,
  `Model` varchar(40) DEFAULT NULL,
  `PlateNumber` varchar(40) DEFAULT NULL,
  `Brand` varchar(40) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `vehicle`
--

INSERT INTO `vehicle` (`Vehicle_ID`, `Customer_ID`, `Model`, `PlateNumber`, `Brand`) VALUES
(6, 18, 'CEVIC', '224TH', 'Honda'),
(7, 18, 'Mustang', 'RF1234K', 'Ford'),
(8, 19, 'BMW 3 Series', 'sd2313g', 'Luxury/Premium'),
(9, 19, 'Mercedes-Benz C-Class', 'th34321', 'Luxury/Premium'),
(10, 19, 'Model 3', 'g334t', 'Tesla'),
(11, 19, 'Model 2', 'kat123', 'Tesla'),
(12, 20, 'Camry', 'j865', 'toyota');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `customer`
--
ALTER TABLE `customer`
  ADD PRIMARY KEY (`Customer_ID`);

--
-- Indexes for table `inventorypart`
--
ALTER TABLE `inventorypart`
  ADD PRIMARY KEY (`Part_ID`);

--
-- Indexes for table `servicerequests`
--
ALTER TABLE `servicerequests`
  ADD PRIMARY KEY (`SR_ID`),
  ADD KEY `Customer_ServiceRequests` (`Customer_ID`),
  ADD KEY `Vehicle_ServiceRequests` (`Vehicle_ID`),
  ADD KEY `InventoryPart_ServiceRequests` (`Part_ID`),
  ADD KEY `User_ServiceRequests` (`User_ID`);

--
-- Indexes for table `user`
--
ALTER TABLE `user`
  ADD PRIMARY KEY (`User_ID`);

--
-- Indexes for table `vehicle`
--
ALTER TABLE `vehicle`
  ADD PRIMARY KEY (`Vehicle_ID`),
  ADD KEY `Customer_Vehicle` (`Customer_ID`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `customer`
--
ALTER TABLE `customer`
  MODIFY `Customer_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `inventorypart`
--
ALTER TABLE `inventorypart`
  MODIFY `Part_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `servicerequests`
--
ALTER TABLE `servicerequests`
  MODIFY `SR_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `user`
--
ALTER TABLE `user`
  MODIFY `User_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `vehicle`
--
ALTER TABLE `vehicle`
  MODIFY `Vehicle_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `servicerequests`
--
ALTER TABLE `servicerequests`
  ADD CONSTRAINT `Customer_ServiceRequests` FOREIGN KEY (`Customer_ID`) REFERENCES `customer` (`Customer_ID`),
  ADD CONSTRAINT `InventoryPart_ServiceRequests` FOREIGN KEY (`Part_ID`) REFERENCES `inventorypart` (`Part_ID`),
  ADD CONSTRAINT `User_ServiceRequests` FOREIGN KEY (`User_ID`) REFERENCES `user` (`User_ID`),
  ADD CONSTRAINT `Vehicle_ServiceRequests` FOREIGN KEY (`Vehicle_ID`) REFERENCES `vehicle` (`Vehicle_ID`),
  ADD CONSTRAINT `servicerequests_ibfk_1` FOREIGN KEY (`Customer_ID`) REFERENCES `customer` (`Customer_ID`),
  ADD CONSTRAINT `servicerequests_ibfk_2` FOREIGN KEY (`Vehicle_ID`) REFERENCES `vehicle` (`Vehicle_ID`),
  ADD CONSTRAINT `servicerequests_ibfk_3` FOREIGN KEY (`Part_ID`) REFERENCES `inventorypart` (`Part_ID`),
  ADD CONSTRAINT `servicerequests_ibfk_4` FOREIGN KEY (`User_ID`) REFERENCES `user` (`User_ID`);

--
-- Constraints for table `vehicle`
--
ALTER TABLE `vehicle`
  ADD CONSTRAINT `Customer_Vehicle` FOREIGN KEY (`Customer_ID`) REFERENCES `customer` (`Customer_ID`),
  ADD CONSTRAINT `vehicle_ibfk_1` FOREIGN KEY (`Customer_ID`) REFERENCES `customer` (`Customer_ID`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
