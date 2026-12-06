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
// / v0.0.9.
// / HRProtect Dependency Manifest, the application's half.
// / This file is data. It defines nothing & does nothing.
// / The Engine's verifyDependsManifest() reads it. Nothing else may.
// / The manifest has two halves, as config.php does. What the Engine needs whatever application bundles it, the parts of the
// / operating system it runs, PHP, its extensions, the web server, Curl, Tar, Bubblewrap & AppArmor's tools, is the Engine's half,
// / Resources/Engine/depends.php, & this half is what HRProtect needs. The two are read as one list, the Engine's first, so a
// / name here may be Required of one there, as ScanCore requires PHP. A name is in one half only.
// / Every program HRProtect runs is declared, the operating system's included. protectCore.php starts no program itself.
// / The Engine starts the worker of a scan, & each scanner pipeline starts its scanner, so what is here is what the pipelines run.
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
// /   Type             apt, php-extension, source, pip, manual, bundled or system.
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
// /   Programs         Optional. The other programs HRProtect runs from the same dependency. No entry here has any.
// /
// / A bundled Type is a microservice this project distributes rather than a package this
// / project installs. It is never installed, never updated & never removed.
// / It is listed so --check-depends, -v & the supply chain audit can all see it.
// / ScanCore is bundled.
// /
// / A system Type is checked & reported like any other entry, & it is never installed, updated or removed.
// / One that is optional & absent is a fact about the host & no problem. Git is declared that way here.
// /
// / Each dependency a pipeline runs has an approval record beside that pipeline, DEPENDENCY_APPROVALS.txt, & every fact in a
// / record is read from this file & the Engine's half. Run  python3 -I Documentation/Build/hrconvert2-approvals.py --refresh
// / after changing either. See Documentation/ABOUT_DEPENDENCIES.txt.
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
$DependsVersion = 'v0.0.9';
// / -----------------------------------------------------------------------------------

// / -----------------------------------------------------------------------------------
$DependsManifest = array(

  // / ---- Scanning. What the Engine needs, PHP, its extensions, the web server, Curl & the sandbox, is the Engine's half,
  // / Resources/Engine/depends.php, read before this one, so it is installed first. ----
  // / Git is here from v0.0.9, because the ScanCore pipeline names every program ScanCore can run, & ScanCore clones its update
  // / repository with git where it is asked to update itself & its UpdateMethod is git. Git was the Engine's until the Engine was
  // / found running none, so it is declared by the application that ships ScanCore.
  // / HRProtect never asks ScanCore to update. A scan runs ScanCore with a file to read & nothing else, in a sandbox that has no network.
  // / So HRProtect has no use for git, & it is Type system: it is reported where the host has it, it is never installed for
  // / HRProtect, & a host without it is as ready as one with it. An administrator who has ScanCore update itself installs git by hand.
  array('Name' => 'Git', 'Binary' => 'git', 'Type' => 'system', 'Package' => 'git',
    'MinimumVersion' => '2.0', 'VersionCommand' => 'git --version', 'VersionPattern' => '/git version (\d+\.\d+)/',
    'Required' => FALSE, 'Subsystem' => 'Virus Scanning', 'Requires' => array(),
    'License' => 'GPL-2.0', 'Source' => 'https://git-scm.com', 'Purpose' => 'Clones ScanCore\'s update repository, where an administrator has ScanCore update itself. HRProtect never asks it to.'),
  // / ScanCore is a standalone virus scanner this project writes & distributes.
  // / It ships inside the ScanCore pipeline's folder from v0.0.9, at Resources/Pipelines/ScanCore/ScanCore, & is a microservice rather than a package.
  // / Until then it was Resources/ScanCore, beside the Engine.
  // / Presence is proved by asking it to report its own version, because a bundled file
  // / being on disk says nothing about whether it runs.
  // / The pattern is anchored to the name rather than matching the first pair of numbers
  // / it finds, because that output also carries timestamps & paths.
  // / The minimum is the release this one bundles & is tested with, so a copy an older ScanCore replaced is reported rather than trusted.
  // / v0.0.9 bundles ScanCore v2.0.0, the release the Engine's library carries. v0.0.8 bundled v1.9.
  // / It is Required, because it is the scanner an installation has before anything else is installed.
  array('Name' => 'ScanCore', 'Binary' => '', 'Type' => 'bundled', 'Package' => '',
    'MinimumVersion' => '2.0', 'VersionCommand' => 'php '.escapeshellarg($InstLoc.DIRECTORY_SEPARATOR.'Resources'.DIRECTORY_SEPARATOR.'Pipelines'.DIRECTORY_SEPARATOR.'ScanCore'.DIRECTORY_SEPARATOR.'ScanCore'.DIRECTORY_SEPARATOR.'ScanCore.php').' -version', 'VersionPattern' => '/ScanCore v([0-9]+\\.[0-9]+)/',
    'Required' => TRUE, 'Subsystem' => 'Virus Scanning', 'Requires' => array('PHP'),
    'License' => 'GPL-3.0', 'Source' => 'Bundled at Resources/Pipelines/ScanCore/ScanCore', 'Purpose' => 'Scans files with definitions this project writes. Written & distributed by this project.'),
  // / ScanCore reads compressed container members & png chunks with zlib, & reports them as incomplete without it.
  // / It is declared from v0.0.9, because ScanCore v2.0.0 names it among what it needs. It scans without it.
  array('Name' => 'PHP Zlib', 'Binary' => '', 'Type' => 'php-extension', 'Package' => 'zlib',
    'MinimumVersion' => '', 'VersionCommand' => 'php -r "exit(extension_loaded(\'zlib\') ? 0 : 1);"', 'VersionPattern' => '',
    'Required' => FALSE, 'Subsystem' => 'Virus Scanning', 'Requires' => array('PHP'),
    'License' => 'PHP-3.01', 'Source' => 'https://www.php.net/manual/en/book.zlib.php', 'Purpose' => 'Lets ScanCore read compressed container members & png chunks, which it reports as incomplete without it.'),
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
