<?php
// / -----------------------------------------------------------------------------------
// / Copyright Information ...
// / HRProtect, Copyright on 11/16/2026 by Justin Grimes, www.github.com/zelon88
// /
// / License Information ...
// / This project is protected by the GNU GPLv3 Open-Source license.
// / https://www.gnu.org/licenses/gpl-3.0.html
// /
// / Application Information ...
// / This application scans the files on a server for threats, reports what it finds
// / & keeps what it is told to keep in a quarantine only root can open.
// /
// / File Information ...
// / v0.0.1.
// / HRProtect Dependency Manifest, the application's half.
// / This file is data. It defines nothing & does nothing.
// / The Engine's verifyDependsManifest() reads it. Nothing else may.
// / The manifest has two halves, as config.php does. What the Engine needs whatever application bundles it, PHP, its
// / extensions, the web server, Curl, Git, Bubblewrap & AppArmor's tools, is the Engine's half, Resources/Engine/depends.php,
// / & this half is what HRProtect needs. The two are read as one list, the Engine's first, so a name here may be
// / Required of one there, as ScanCore requires PHP. A name is in one half only.
// /
// / $InstLoc is in scope while this file is read, because verifyDependsManifest declares it
// / global before the require. A bundled dependency uses it rather than a hardcoded path.
// /
// / The array order is the install order, read top to bottom, after the Engine's half.
// / A dependency also declares what it Requires, which is checked before it is installed.
// /
// / Each entry carries the following.
// /   Name             Human readable name, used in every report.
// /   Binary           The executable that proves it is installed. Empty for a library.
// /   Type             apt, source, pip, manual or bundled.
// /   Package          The package name for Type. Several may be space separated.
// /   MinimumVersion   The oldest version this release accepts. Empty means any.
// /   VersionCommand   A command that prints a version. Empty when there is nothing to ask.
// /   VersionPattern   A regular expression with one capture group holding the version.
// /   Required         TRUE refuses the subsystem when absent. FALSE downgrades it.
// /   Subsystem        Which part of HRProtect stops working without it.
// /   Requires         Names that must already be installed.
// /   License          The licence it ships under. Read by the supply chain audit.
// /   Source           Where it comes from. Read by the supply chain audit.
// /   Purpose          Why HRProtect needs it. Read by the supply chain audit.
// /
// / A bundled Type is a microservice this project distributes rather than a package this
// / project installs. It is never installed, never updated & never removed.
// / It is listed so --check-depends, -v & the supply chain audit can all see it.
// / ScanCore is bundled.
// /
// / Hardware Requirements ...
// / This application requires at least a Raspberry Pi Model B+ or greater.
// / This application will run on just about any x86 or x64 computer.
// /
// / Dependency Requirements ...
// / This file & Resources/Engine/depends.php are the authoritative list of dependencies, & nothing else is.
// / Run  php protectCore.php -v  to see what this installation has.
// /
// / <3 Open-Source
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / Refuse direct execution. This file is a component & has no standalone context.
// / This halt cannot use quickDie. Reaching this line means protectCore.php was never
// / loaded, so quickDie is not defined & calling it would replace a clear refusal with an
// / undefined function error.
if (!isset($CoreLoaded) or $CoreLoaded !== TRUE) die('ERROR!!! HRProtect-2: This file cannot process your request! Please submit your request to protectCore.php instead!'.PHP_EOL);
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
// / The component version. protectCore.php reads this without executing the file.
$DependsVersion = 'v0.0.1';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
$DependsManifest = array(

  // / ---- Scanning. What the Engine needs, PHP, its extensions, the web server, Curl, Git & the sandbox, is the Engine's half,
  // / Resources/Engine/depends.php, read before this one, so it is installed first. ----
  // / ScanCore is a standalone virus scanner this project writes & distributes.
  // / It ships inside the application & is a microservice rather than a package.
  // / Presence is proved by asking it to report its own version, because a bundled file
  // / being on disk says nothing about whether it runs.
  // / The pattern is anchored to the name rather than matching the first pair of numbers
  // / it finds, because that output also carries timestamps & paths.
  // / The minimum is the release this one bundles & is tested with, so a copy an older ScanCore replaced is reported rather than trusted.
  // / It is Required, because it is the scanner an installation has before anything else is installed.
  array('Name' => 'ScanCore', 'Binary' => '', 'Type' => 'bundled', 'Package' => '',
    'MinimumVersion' => '1.9', 'VersionCommand' => 'php '.escapeshellarg($InstLoc.DIRECTORY_SEPARATOR.'Resources'.DIRECTORY_SEPARATOR.'ScanCore'.DIRECTORY_SEPARATOR.'ScanCore.php').' -version', 'VersionPattern' => '/ScanCore v([0-9]+\\.[0-9]+)/',
    'Required' => TRUE, 'Subsystem' => 'Virus Scanning', 'Requires' => array('PHP'),
    'License' => 'GPL-3.0', 'Source' => 'Bundled at Resources/ScanCore', 'Purpose' => 'Scans files with definitions this project writes. Written & distributed by this project.'),
  // / ClamAV is the host's own scanner, & HRProtect runs it where it is installed.
  // / It is optional, because ScanCore scans without it, & because the package a distribution ships brings a
  // / service that fetches signatures from ClamAV's mirrors, which is an administrator's decision to make.
  // / Only clamscan is run, so the daemon is not asked for.
  array('Name' => 'ClamAV', 'Binary' => 'clamscan', 'Type' => 'apt', 'Package' => 'clamav',
    'MinimumVersion' => '0.103', 'VersionCommand' => 'clamscan --version', 'VersionPattern' => '/ClamAV (\d+\.\d+)/',
    'Required' => FALSE, 'Subsystem' => 'Virus Scanning', 'Requires' => array(),
    'License' => 'GPL-2.0', 'Source' => 'https://www.clamav.net', 'Purpose' => 'Scans files with the signatures the host keeps for it. Used where it is installed.'));
// / -----------------------------------------------------------------------------------
?>
