#!/bin/bash
# HRProtect v1.0.1 on the HRProprietary Engine v5.1.7. End to end tests, against a copy this script installs itself.
#
#   sudo bash /path/to/HRProtect/Documentation/Build/Tests/contained-install.sh bash Documentation/Build/Tests/hrprotect-e2e.sh /path/to/HRProtect [/path/to/kit]
#
# It runs only inside contained-install.sh, which is the Engine's own from v0.0.9 & which the tree carries, & stops where it is anywhere else,
# before it has done anything.
# There the installation, the web root, the ClamAV database folder & everything this script makes are memory,
# everything else is read only, & all of it is gone when this script ends.
#
# What was typed after its name is the tree to install & the starter kit to compare with, & each is only read.
# Every path this script writes is beneath /DATA, /mnt/scratch, /tmp or the ClamAV database folder in memory. None is made from what was typed.
# What it scans is kept beneath /DATA, beside the installation, so that a file is quarantined & put back on one filesystem,
# as it is on most servers. One scenario scans beneath /mnt/scratch, which is another filesystem in here.
# It holds no rm & no rmdir. A scenario that would need something gone uses a folder of its own instead.
# It holds two mv, each of one named file inside the installation in memory, where an administrator detaches a Core.
# From v0.0.4 it holds two more, of the one signature this script itself wrote into the ClamAV database folder in memory,
# out to /tmp & back, so that ClamAV is a scanner that is not working for as long as it is away.
# From v0.0.5 it holds eight more, each of one named file out to /tmp & back: that signature again, the pipelineConfig.php of the
# ClamAV pipeline, the pipeline.php of the Quarantine pipeline & the Event Core, so that --app-coverage meets a part that is not watching.
# It also writes one small file of PHP to /tmp, which compares what --app-coverage printed with what ABOUT_COVERAGE.txt shows.
# From v1.0.1 it stops, with status 4 & the reason, where the installation it has just made can build no sandbox, before it makes a check.
# From v0.0.7 it runs --app-scan-scheduled, --setup --install-service & -fp from the tree a second time, over the installation in memory.
# It starts one run on a schedule in a session of its own & sends every process of that run TERM, where ClamAV & pcntl are here.
# systemd is not running in here. No unit is written by anything this script runs, & it holds a check that none was.
# It copies the installed config.php to /tmp once more, & copies the one the Engine kept in Last-Installed-Version back over the one in use.
# From v0.0.8 it runs --app-coverage-scheduled, & installs the tree over the installation in memory a third time.
# It holds four more mv, each of one named file out to /tmp & back: the pipelineConfig.php of the Quarantine pipeline & the Event Core,
# so that a check on a schedule meets a part that stopped watching. It writes one line over coverage.state in the scan folder in memory,
# & copies the installed config.php to /tmp a third time.
# It runs that command in a mount namespace of the command's own, in which /home, /root, /run/user, /tmp & /var/tmp are each an empty tmpfs,
# as the unit of the check is given them, & once with /DATA hidden the same way. Those mounts end with the command they were made for.
# Nothing outside such a namespace is mounted over, & nothing is unmounted by hand. It runs two checks at one moment, once.
# From v0.0.9 it holds three more mv, each of one named file of the installation in memory: ScanCore.php to another name beside it & back, & the file this
# script writes where ScanCore.php stood, out to /tmp. That file is ScanCore but that it never finishes a file of a megabyte or more, so that a scanner
# is stopped at the Engine's time limit on any machine, however fast. It also copies the dependency approval records of the ScanCore & ClamAV pipelines
# to /tmp, changes the day each approval in the installed copies expires on, & copies the two back, so that an approval is current, has lapsed
# or is required whatever day this is run. No count of warnings this script makes depends on that day.
# From v1.0.0 it holds three more mv, each of one named file of the installation in memory: ScanCore.php to another name beside it & back, & the file this
# script writes where ScanCore.php stood, out to /tmp. That file & one like it beneath /DATA each stand in for a scanner. Neither scans. Each tries to open
# what it is told to, to write to it, & writes nothing. The second is bound over clamscan in a mount namespace of one scan's own, & the bind ends with that scan.
# From v1.0.1 it holds three more mv, each of one named file of the installation in memory: ScanCore.php to another name beside it & back, & the file this
# script writes where ScanCore.php stood, out to /tmp. That file is ScanCore, but that it leaves a link, a pipe or a second name where its log was, for a
# file whose name asks for it. What it leaves is inside the scratch folder of the scan that ran it, which that scan removes.
# HRProtect's own --app-purge removes what HRProtect itself quarantined, in the quarantine in memory.
#
# Named a starter kit, it also puts the kit's kernel, Engine & Setup Core into the installed copy, one at a time,
# expects each to be refused, & puts the installed one back. From v0.0.9 the kit is the canon Engine's own tree, whose files carry no
# lineage mark, so each is refused by the mark HRProtect's pin of it carries.
# It wants ClamAV for the scans it has to catch while they run, & says what it skipped where ClamAV is not installed.
# It starts scans in the background, stops them, sends two a signal & kills one, & waits for each to be gone.

TREE=${1:-}
KIT=${2:-}
stop() { echo "STOPPED. $1 Nothing was run. See Documentation/Build/Tests/README_HRPROTECT.txt." >&2; exit 4; }
[ "${HRP_CONTAINED:-}" = "1" ] && [ "${HRP_INSTALL:-}" = "1" ] || stop "This script runs only inside the contained-install.sh the tree carries, in Documentation/Build/Tests."
[ "$(id -u)" = "0" ] || stop "It is not running as root."
[ -w / ] && stop "The filesystem root can be written here."
[ "$(stat -f -c %T /DATA 2>/dev/null)" = "tmpfs" ] || stop "/DATA is not memory made for this run."
[ "$(stat -f -c %T /mnt/scratch 2>/dev/null)" = "tmpfs" ] || stop "/mnt/scratch is not memory made for this run."
[ "$(stat -f -c %T /tmp 2>/dev/null)" = "tmpfs" ] || stop "/tmp is not memory made for this run."
case "$TREE" in /*) ;; *) stop "Name the tree to install from the filesystem root.";; esac
[ -f "$TREE/protectCore.php" ] || stop "$TREE holds no protectCore.php."
[ -w "$TREE/protectCore.php" ] && stop "$TREE can be written here."
[ -e /DATA/HRProtect ] && stop "/DATA already holds an installation."

DATA=/DATA/HRProtect
P=$DATA/Application/protectCore.php
A=$DATA/Application
CONF=$A/Resources/config.php
EV=$DATA/Events
W=/DATA/e2e
FAR=/mnt/scratch/far
PASS=0; FAIL=0
ok()   { PASS=$((PASS+1)); }
bad()  { FAIL=$((FAIL+1)); echo "  FAIL  $1"; [ -n "${2:-}" ] && echo "$2" | head -12 | cut -c1-400 | sed 's/^/        /'; }
run()  { OUT=$(php $P "$@" 2>&1 </dev/null); ST=$?; }
is()   { [ "$ST" = "$2" ] && ok || bad "$1: status $ST, expected $2" "$OUT"; }
has()  { echo "$OUT" | grep -qF -- "$2" && ok || bad "$1: output lacks [$2]" "$OUT"; }
lacks(){ echo "$OUT" | grep -qF -- "$2" && bad "$1: output holds [$2]" "$OUT" || ok; }
yes()  { eval "$2" >/dev/null 2>&1 && ok || bad "$1"; }
setconf() { sed -i "s|^\$$1 = .*;|\$$1 = $2;|" $CONF; }
eicar() { php -r '$e = "X5O!P%@AP[4\\PZX54(P^)7CC)7}\$"."EICAR-STANDARD-ANTIVIRUS-TEST-FILE!\$H+H*"; file_put_contents($argv[1], $e);' "$1"; }
clamthreat() { printf 'this file stands in for a threat only ClamAV knows\n' > "$1"; }
emptyq() { for f in $DATA/Quarantine/*.quarantined; do [ -e "$f" ] && php $P --app-purge $(basename $f .quarantined) -y >/dev/null 2>&1 </dev/null; done; }
# How many events the record holds, & how many times a sentence is in the log every command shares.
evcount() { cat $EV/Events-*.jsonl 2>/dev/null | wc -l; }
logcount() { cat $DATA/Engine/HRProtect_Cli_* 2>/dev/null | grep -cF -- "$1"; }
# Holds the events kept since a mark to a check written in PHP. $e is those events, oldest first, & $a is what else was handed over.
ev() {
  local label=$1 mark=$2 check=$3; shift 3
  if php -r '$e = array(); foreach (glob($argv[1]."/Events-*.jsonl") as $f) foreach (file($f, FILE_IGNORE_NEW_LINES) as $l) $e[] = json_decode($l, TRUE); $e = array_slice($e, (int)$argv[2]); $a = array_slice($argv, 4); exit((eval("return (".$argv[3].");") === TRUE) ? 0 : 1);' "$EV" "$mark" "$check" "$@" 2>/dev/null; then ok
  else bad "$label" "$(cat $EV/Events-*.jsonl 2>/dev/null | tail -n +$((mark + 1)))"; fi; }

HAVECLAM=0
if command -v clamscan >/dev/null 2>&1 && [ "$(stat -f -c %T /var/lib/clamav 2>/dev/null)" = "tmpfs" ]; then
  HAVECLAM=1; echo "ba80a158a3ee5510266c6741be829691:51:HRProtect.Test.Threat" > /var/lib/clamav/hrprotect-test.hdb
else echo "  SKIPPED  everything that needs ClamAV, because it is not installed or its database folder is not memory"; fi
mkdir -p $W/tree/sub/deep $W/clean/a/b

# 0. -fp installs the tree, makes this application's folders & gives each to root alone.
OUT=$(cd "$TREE" && php protectCore.php -fp 2>&1 </dev/null); ST=$?
# Before its first check it sees that the installation it made can build a sandbox, which every scan needs. The Engine proves that as -fp ends, & says so in its own row.
# From v1.0.1. Until then it went on, & on such a host 244 checks failed, the first of them a line of -fp's that names a remedy which cannot work in here.
if echo "$OUT" | grep -qF "Bubblewrap cannot build a namespace."; then echo "STOPPED. The installation this made cannot build a sandbox with bubblewrap in here, so it would run no scan, & every check that rests on one would fail & not say why. A host that restricts user namespaces does this, as Ubuntu 24.04 does through AppArmor as it is shipped: the Engine answers it with a copy of bubblewrap & a profile of its own, which cannot be installed where the root is read only. Run this where an account may build a user namespace. No check was made. See Documentation/Build/Tests/README_HRPROTECT.txt, WHAT A HOST MUST HAVE." >&2; exit 4; fi
is "-fp from the tree" 0; has "-fp from the tree" "into $A."; lacks "-fp from the tree" "FAILED"; lacks "-fp from the tree" "REFUSED"
yes "the installation holds the entry point & the Engine's Event Core, & nothing where HRProtect's own core & ScanCore were until v0.0.9" "[ -f $P ] && [ -f $A/Resources/Engine/Cores/eventCore.php ] && [ ! -e $A/Resources/Cores ] && [ ! -e $A/Resources/ScanCore ] && [ -f $A/Resources/Pipelines/ScanCore/ScanCore/ScanCore.php ]"
for f in Quarantine Reports Scans Events; do yes "$f is root's & 0700" "[ \"\$(stat -c '%U %G %a' $DATA/$f)\" = 'root root 700' ]"; done
run -v; is "-v after -fp" 0; lacks "-v after -fp" "check(s) failed"; has "-v after -fp" "Event Core                  OK, "; has "-v after -fp" "Events                      OK, holds 0 file(s), at $EV"

# 1. A clean tree is clean, & a scan keeps an event as it begins & one as it ends.
echo one > $W/clean/one.txt; echo two > $W/clean/a/two.txt; echo three > $W/clean/a/b/three.txt
MARK=$(evcount)
run --app-scan $W/clean; is "clean tree" 0; has "clean tree" "Files read                  3"; has "clean tree" "Clean                       3"; has "clean tree" "Scanner runs                1"
yes "the scan folder is left holding its lock & its state, & nothing a scan read" "[ \"\$(ls $DATA/Scans | tr '\\n' ' ')\" = 'scan.lock scan.state ' ]"
ev "a clean scan keeps two events, both info" $MARK 'count($e) === 2 && $e[0]["Kind"] === "scan.started" && $e[0]["Severity"] === "info" && $e[1]["Kind"] === "scan.finished" && $e[1]["Severity"] === "info" && $e[1]["Detail"]["Status"] === 0 && $e[1]["Detail"]["Tally"]["Read"] === 3'
ev "each names what was scanned twice, & the scan" $MARK '$e[0]["Subject"]["Path"] === $a[0] && base64_decode($e[0]["Subject"]["PathEncoded"]) === $a[0] && $e[0]["Subject"]["ScanId"] === $e[1]["Subject"]["ScanId"] && preg_match("/^[0-9]{8}-[0-9]{6}-[a-f0-9]{12}$/", $e[0]["Subject"]["ScanId"]) === 1 && $e[0]["Detail"]["Detached"] === FALSE && $e[1]["Detail"]["Report"] === $a[1]."/Scan-".$e[1]["Subject"]["ScanId"].".json"' "$W/clean" "$DATA/Reports"
yes "the record is one file for the day, root's & 0600" "[ \"\$(stat -c '%U %a' $EV/Events-\$(date -u +%Y%m%d).jsonl)\" = 'root 600' ] && [ \$(ls $EV | wc -l) = 1 ]"

# 2. An infected file another account keeps to itself is found, quarantined & put back as it was, & each is an event.
eicar $W/tree/sub/eicar.com; chown www-data:www-data $W/tree/sub/eicar.com; chmod 0600 $W/tree/sub/eicar.com; echo fine > $W/tree/fine.txt
BEFORE=$(stat -c '%i %U %G %a %Y' $W/tree/sub/eicar.com)
MARK=$(evcount)
run --app-scan $W/tree; is "eicar" 1; has "eicar" "Infected    $W/tree/sub/eicar.com"; has "eicar" "quarantined as"; has "eicar" "Trojan.Eicar"
yes "the infected file is gone from where it was" "[ ! -e $W/tree/sub/eicar.com ]"
ID=$(ls $DATA/Quarantine | grep quarantined | sed 's/.quarantined//')
yes "the quarantined file is root's & 0600" "[ \"\$(stat -c '%U %a' $DATA/Quarantine/$ID.quarantined)\" = 'root 600' ]"
ev "a scan that found a file keeps three events: it began, the file, it ended" $MARK 'count($e) === 3 && $e[0]["Kind"] === "scan.started" && $e[1]["Kind"] === "file.infected" && $e[1]["Severity"] === "high" && $e[1]["Source"] === "scan" && $e[1]["Category"] === 1 && $e[2]["Kind"] === "scan.finished" && $e[2]["Severity"] === "low" && $e[2]["Detail"]["Status"] === 1'
ev "the event of the file names it twice, the scan & what it was quarantined as" $MARK '$e[1]["Subject"]["Path"] === $a[0] && base64_decode($e[1]["Subject"]["PathEncoded"]) === $a[0] && $e[1]["Subject"]["QuarantineId"] === $a[1] && $e[1]["Subject"]["ScanId"] === $e[0]["Subject"]["ScanId"] && $e[1]["Summary"] === "A scan found ".$a[0]." infected & quarantined it as ".$a[1]."."' "$W/tree/sub/eicar.com" "$ID"
ev "& says what became of it & what the scanner said" $MARK '$e[1]["Detail"]["Outcome"] === "quarantined" && $e[1]["Detail"]["Scanners"] === array("scancore" => "infected") && $e[1]["Detail"]["LineCount"] === count($e[1]["Detail"]["Lines"]) && strpos($e[1]["Detail"]["Lines"][0], "scancore: Infected: eicar.com (Trojan.Eicar") === 0'
run --app-quarantine; is "list" 0; has "list" "$ID"; has "list" "$W/tree/sub/eicar.com"; has "list" "1 file(s) are quarantined"
run --app-quarantine $ID; is "show" 0; has "show" "Owner, group & mode         33, 33 & 0600"; has "show" "275a021bbfb6489e54d471899f7db9d1663fc695ec2fe2a2c4538aabf651fd0f"
REPORT=$(ls -t $DATA/Reports | head -1)
yes "the report is one JSON document that names the file" "php -r '\$r = json_decode(file_get_contents(\$argv[1]), TRUE); exit((is_array(\$r) && \$r[\"ExitStatus\"] === 1 && \$r[\"Findings\"][0][\"Verdict\"] === \"infected\" && base64_decode(\$r[\"Findings\"][0][\"PathEncoded\"]) === \$argv[2]) ? 0 : 1);' $DATA/Reports/$REPORT $W/tree/sub/eicar.com"
yes "the report is root's & 0600" "[ \"\$(stat -c '%U %a' $DATA/Reports/$REPORT)\" = 'root 600' ]"
MARK=$(evcount)
run --app-restore $ID; is "restore" 0; has "restore" "Put back at $W/tree/sub/eicar.com"
yes "it is back exactly as it was" "[ \"\$(stat -c '%i %U %G %a %Y' $W/tree/sub/eicar.com)\" = \"$BEFORE\" ]"
ev "a file put back is one event, from the quarantine, of medium severity" $MARK 'count($e) === 1 && $e[0]["Source"] === "quarantine" && $e[0]["Kind"] === "quarantine.restored" && $e[0]["Severity"] === "medium" && $e[0]["Subject"]["QuarantineId"] === $a[1] && base64_decode($e[0]["Subject"]["PathEncoded"]) === $a[0] && $e[0]["Summary"] === "The quarantined file ".$a[1]." was put back at ".$a[0]."."' "$W/tree/sub/eicar.com" "$ID"
run --app-quarantine; has "list after restore" "0 file(s) are quarantined"
# The same on another filesystem, where a file cannot be given a second name & is copied. It goes back as it was, in a new file.
mkdir -p $FAR; eicar $FAR/eicar.com; chown www-data:www-data $FAR/eicar.com; chmod 0640 $FAR/eicar.com
BEFOREFAR=$(stat -c '%U %G %a %s' $FAR/eicar.com; md5sum < $FAR/eicar.com)
MARK=$(evcount)
run --app-scan $FAR; is "eicar on another filesystem" 1; has "eicar on another filesystem" "quarantined as"; yes "it is gone from where it was" "[ ! -e $FAR/eicar.com ]"
ID=$(ls $DATA/Quarantine | grep quarantined | sed 's/.quarantined//')
run --app-restore $ID; is "restore to another filesystem" 0; has "restore to another filesystem" "Put back at $FAR/eicar.com"
yes "it is back with its owner, its group, its mode & what it held" "[ \"\$(stat -c '%U %G %a %s' $FAR/eicar.com; md5sum < $FAR/eicar.com)\" = \"$BEFOREFAR\" ]"
ev "& the scan & the restore are in the record as they are on one filesystem" $MARK 'count($e) === 4 && $e[1]["Kind"] === "file.infected" && $e[1]["Detail"]["Outcome"] === "quarantined" && $e[3]["Kind"] === "quarantine.restored" && base64_decode($e[3]["Subject"]["PathEncoded"]) === $a[0]' "$FAR/eicar.com"

# 3. report leaves the file where it is.
setconf InfectedFileAction "'report'"
MARK=$(evcount)
run --app-scan $W/tree; is "report action" 1; has "report action" "Left where it is, as config.php says."; lacks "report action" "quarantined as"
yes "a reported file is still there" "[ -e $W/tree/sub/eicar.com ]"
ev "a file config.php says to report is high & not critical, & its event says it was reported" $MARK 'count($e) === 3 && $e[1]["Kind"] === "file.infected" && $e[1]["Severity"] === "high" && $e[1]["Detail"]["Outcome"] === "reported" && $e[1]["Subject"]["QuarantineId"] === ""'
setconf InfectedFileAction "'burn'"
run --app-scan $W/tree; is "invalid action" 1; has "invalid action" "is neither quarantine nor report"; yes "an invalid action moves nothing" "[ -e $W/tree/sub/eicar.com ]"
run -v; has "version report names an invalid action, as a row that failed" "Infected files              FAILED, NOT VALID in config.php, so each is reported & left where it is"
setconf InfectedFileAction "'quarantine'"

# 4. ClamAV, every scanner, & the = form of an argument.
if [ $HAVECLAM = 1 ]; then
  clamthreat $W/tree/sub/deep/clam.bin
  run --app-scan $W/tree clamav; is "clamav" 1; has "clamav" "clamav: Infected: clam.bin (HRProtect.Test.Threat.UNOFFICIAL)"; lacks "clamav" "eicar.com"
  ID=$(ls $DATA/Quarantine | grep quarantined | sed 's/.quarantined//'); run --app-restore $ID; is "restore clam" 0
  MARK=$(evcount)
  run --app-scan=$W/tree all; is "all, = form" 1; has "all, = form" "with scancore & clamav"; has "all, = form" "scancore: Infected: eicar.com"; has "all, = form" "clamav: Infected: clam.bin"; has "all, = form" "Infected                    2"
  ev "two scanners & two files are four events, & each file names the scanner that knew it" $MARK 'count($e) === 4 && $e[0]["Detail"]["Scanners"] === array("scancore", "clamav") && $e[1]["Kind"] === "file.infected" && $e[2]["Kind"] === "file.infected" && count(array_filter(array($e[1], $e[2]), function ($x) { return $x["Detail"]["Scanners"] === array("clamav" => "infected"); })) === 1 && count(array_filter(array($e[1], $e[2]), function ($x) { return $x["Detail"]["Scanners"] === array("scancore" => "infected"); })) === 1'
  emptyq
fi
run --app-scan $W/clean nosuchscanner; is "unknown scanner" 2; has "unknown scanner" "There is no scanner called nosuchscanner"

# 5. One file, & what cannot be scanned.
eicar $W/tree/sub/eicar.com
run --app-scan $W/tree/fine.txt; is "one clean file" 0; has "one clean file" "Files read                  1"; has "one clean file" "Folders read                0"
run --app-scan $W/tree/sub/eicar.com; is "one infected file" 1; emptyq
MARK=$(evcount)
run --app-scan; is "no path" 2; has "no path" "Name the file or the folder to scan"
run --app-scan $W/missing; is "missing path" 2; has "missing path" "does not exist"
run --app-scan /proc/self; is "kernel filesystem" 2; has "kernel filesystem" "which the kernel fills"
run --app-nothing; is "unknown command" 2; has "unknown command" "HRProtect has no --app-nothing command"
yes "what was refused before a scan could begin kept no event" "[ \$(evcount) = $MARK ]"
mkfifo $W/clean/fifo; ln -s /etc $W/clean/etc-link; ln -s $W/clean/one.txt $W/clean/file-link
run --app-scan $W/clean; is "links & a fifo" 0; has "links & a fifo" "Links passed over           2"; has "links & a fifo" "Other things passed over    1"; has "links & a fifo" "Files read                  3"
ln -s $W/clean $W/link-to-clean
run --app-scan $W/link-to-clean; is "a path that is a link is resolved once" 0; has "a path that is a link is resolved once" "Scanning $W/clean with"

# 6. A file a scanner cannot read in full is never called clean. It is counted, & is not an event.
mkdir -p $W/incomplete; echo plain > $W/incomplete/plain.txt
python3 -c "
import zipfile, sys
z = zipfile.ZipFile(sys.argv[1], 'w', zipfile.ZIP_BZIP2); z.writestr('member.txt', 'text ' * 200); z.close()" $W/incomplete/bzip.zip
MARK=$(evcount)
run --app-scan $W/incomplete; is "incomplete" 3; has "incomplete" "Incomplete  $W/incomplete/bzip.zip"; has "incomplete" "Not read in full            1"; yes "an incomplete file is left where it is" "[ -e $W/incomplete/bzip.zip ]"
ev "a scan that could not read everything ends with an event of medium severity, & the file itself is not one" $MARK 'count($e) === 2 && $e[1]["Kind"] === "scan.finished" && $e[1]["Severity"] === "medium" && $e[1]["Detail"]["Status"] === 3 && $e[1]["Detail"]["Tally"]["Incomplete"] === 1'

# 6b. Every command of a scanner has a time limit, which is the Engine's from its v5.0.0, & the contract sets an hour for a scan. Every check here was added for v0.0.9.
# A scanner the Engine stopped at it gave no verdict, so the file it was reading is never called clean, & the files beside it are still judged.
# How long ScanCore takes is how fast the machine is, so a file of this script's own stands where ScanCore.php is for this section. It is ScanCore,
# but that it never finishes where it is handed a file of a megabyte or more. ScanCore is kept beside it under another name, & is put back.
SC=$A/Resources/Pipelines/ScanCore/ScanCore
yes "config.php sets an hour for a scan, as the contract HRProtect ships with says" "grep -qxF \"\\\$MaximumPerConversionRuntime = array('Scan' => 3600);\" $CONF"
mkdir -p $W/timed; echo small > $W/timed/small.txt; head -c 2000000 /dev/zero > $W/timed/slow.bin
run --app-scan $W/timed; is "a file of two megabytes & a small one, within the hour" 0; has "both are read & are clean" "Clean                       2"
mv $SC/ScanCore.php $SC/ScanCore.kept.php
cat > $SC/ScanCore.php <<'STANDIN'
<?php
// Documentation/Build/Tests/hrprotect-e2e.sh of HRProtect writes this where ScanCore.php is, for one section, & puts ScanCore back. It is ScanCore, kept beside it as ScanCore.kept.php,
// but that it never finishes where it is handed a file of a megabyte or more, which stands in for a file a scanner cannot finish within its time limit.
$handed = isset($argv[1]) ? (string)$argv[1] : '';
$found = FALSE;
if (is_file($handed)) $found = (filesize($handed) >= 1048576);
else if (is_dir($handed)) foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($handed, FilesystemIterator::SKIP_DOTS)) as $entry) if ($entry->isFile() && $entry->getSize() >= 1048576) $found = TRUE;
if ($found) sleep(600);
require __DIR__.'/ScanCore.kept.php';
STANDIN
chmod --reference=$SC/ScanCore.kept.php $SC/ScanCore.php
run --app-scan $W/timed/small.txt; is "the file that stands in for ScanCore still judges a small file" 0; has "the file that stands in for ScanCore still judges a small file" "Clean                       1"
setconf MaximumPerConversionRuntime "array('Scan' => 3)"
MARK=$(evcount); STOPPED=$(logcount 'ScanCore exited 124 scanning slow.bin, which is not a verdict.'); BOTH=$(logcount 'ScanCore exited 124 scanning files, which is not a verdict.'); LEFT=$(ls $DATA/Scans | tr '\n' ' ')
run --app-scan $W/timed; is "a scan whose scanner was stopped at its time limit" 3
has "the file the scanner could not finish is not read in full" "Incomplete  $W/timed/slow.bin"; has "& is counted as that" "Not read in full            1"
has "the file beside it is judged, alone, & is clean" "Clean                       1"; has "the scanner ran once for the two & once for each" "Scanner runs                3"
lacks "nothing is called infected or quarantined" "quarantined as"
yes "the log says the scanner was stopped & gave no verdict, of the two & then of the one" "[ \"\$(logcount 'ScanCore exited 124 scanning slow.bin, which is not a verdict.')\" = $((STOPPED+1)) ] && [ \"\$(logcount 'ScanCore exited 124 scanning files, which is not a verdict.')\" = $((BOTH+1)) ]"
yes "the file is where it was" "[ -e $W/timed/slow.bin ] && [ \"\$(stat -c %s $W/timed/slow.bin)\" = 2000000 ]"
yes "no scanner is left running, & the scan folder holds what it held before" "! pgrep -f -- '/res/ScanCore' >/dev/null && [ -n '$LEFT' ] && [ \"\$(ls $DATA/Scans | tr '\\n' ' ')\" = '$LEFT' ]"
ev "a scan whose scanner was stopped ends with an event of medium severity, & the file itself is not one" $MARK 'count($e) === 2 && $e[1]["Kind"] === "scan.finished" && $e[1]["Severity"] === "medium" && $e[1]["Detail"]["Status"] === 3 && $e[1]["Detail"]["Tally"]["Incomplete"] === 1 && $e[1]["Detail"]["Tally"]["Clean"] === 1'
setconf MaximumPerConversionRuntime "array('Scan' => 3600)"
mv $SC/ScanCore.php /tmp/ScanCore.standin.php; mv $SC/ScanCore.kept.php $SC/ScanCore.php
yes "ScanCore is back as the tree carries it, & nothing else is where it stood" "cmp -s $SC/ScanCore.php $TREE/Resources/Pipelines/ScanCore/ScanCore/ScanCore.php && [ ! -e $SC/ScanCore.kept.php ]"
run --app-scan $W/timed; is "with ScanCore & the hour back, the same two files" 0; has "both are clean again" "Clean                       2"

# 7. Another filesystem is named & not entered.
mkdir -p $W/outer/mounted; echo fine > $W/outer/fine.txt; mount -t tmpfs -o mode=0755 tmpfs $W/outer/mounted; eicar $W/outer/mounted/hidden.com
run --app-scan $W/outer; is "another filesystem" 0; has "another filesystem" "Filesystems not entered     1"; has "another filesystem" "$W/outer/mounted is another filesystem"
run --app-scan $W/outer/mounted; is "the same filesystem by name" 1; emptyq
umount $W/outer/mounted

# 8. A name built to forge a line never reaches the terminal, the log, the report or the event record as it was written.
mkdir -p $W/hostile
php -r 'file_put_contents($argv[1]."/a\nInfected    etc-passwd\x1b[2J.com", "X5O!P%@AP[4\\PZX54(P^)7CC)7}\$"."EICAR-STANDARD-ANTIVIRUS-TEST-FILE!\$H+H*");' $W/hostile
MARK=$(evcount)
run --app-scan $W/hostile; is "hostile name" 1
yes "no escape character is printed" "! (echo \"\$OUT\" | grep -q \$'\\x1b')"
yes "no forged line is printed" "! (echo \"\$OUT\" | grep -q '^Infected    etc-passwd')"
has "hostile name" "a?Infected    etc-passwd?[2J.com"
LOG=$(ls -t $DATA/Engine/HRProtect_Cli_* | head -1)
yes "no escape character is logged" "! grep -q \$'\\x1b' $LOG"
yes "the log holds the finding on one line" "grep -q 'A scan found .*a?Infected    etc-passwd?\[2J.com infected & quarantined it as' $LOG"
REPORT=$(ls -t $DATA/Reports | head -1); yes "no escape character is in the report" "! grep -q \$'\\x1b' $DATA/Reports/$REPORT"
yes "no escape character is in the event record, & every line of it is ASCII" "! grep -q \$'\\x1b' $EV/Events-*.jsonl && ! LC_ALL=C grep -q '[^ -~]' $EV/Events-*.jsonl"
ev "the event names the file as a person may read it, & holds its very bytes beside that" $MARK '$e[1]["Kind"] === "file.infected" && $e[1]["Subject"]["Path"] === $a[0]."/a?Infected    etc-passwd?[2J.com" && base64_decode($e[1]["Subject"]["PathEncoded"]) === $a[0]."/a\nInfected    etc-passwd\x1b[2J.com"' "$W/hostile"
run --app-events; is "listing after a hostile name" 0; has "listing after a hostile name" "a?Infected    etc-passwd?[2J.com"
yes "no escape character is listed, & no forged line" "! (echo \"\$OUT\" | grep -q \$'\\x1b') && ! (echo \"\$OUT\" | grep -q '^Infected    etc-passwd')"
ID=$(ls $DATA/Quarantine | grep quarantined | sed 's/.quarantined//' | head -1); run --app-restore $ID; is "restore hostile name" 0
yes "the hostile name is back byte for byte" "php -r 'exit(file_exists(\$argv[1].\"/a\\nInfected    etc-passwd\\x1b[2J.com\") ? 0 : 1);' $W/hostile"

# 9. Many files, small batches. Every infected file is found whatever batch it falls in.
mkdir -p $W/many; for i in $(seq 1 40); do echo "file $i" > $W/many/f$i.txt; done; eicar $W/many/f7.txt; eicar $W/many/f23.txt
if [ $HAVECLAM = 1 ]; then clamthreat $W/many/f31.txt; MANYSCANNER=all; else eicar $W/many/f31.txt; MANYSCANNER=scancore; fi
setconf ScanBatchFiles 8
MARK=$(evcount)
run --app-scan $W/many $MANYSCANNER; is "batches" 1; has "batches" "Files read                  40"; has "batches" "Infected                    3"; has "batches" "Clean                       37"; has "batches" "Quarantined                 3"
yes "the three are gone & the rest are there" "[ ! -e $W/many/f7.txt ] && [ ! -e $W/many/f23.txt ] && [ ! -e $W/many/f31.txt ] && [ \$(ls $W/many | wc -l) = 37 ]"
ev "three files found are three events between the two of the scan" $MARK 'count($e) === 5 && count(array_filter($e, function ($x) { return $x["Kind"] === "file.infected" && $x["Detail"]["Outcome"] === "quarantined"; })) === 3 && $e[4]["Detail"]["Tally"]["Quarantined"] === 3'
setconf ScanBatchFiles 500

# 10. The findings limit stops a scan, & says so.
for i in 1 2 3 4 5; do eicar $W/many/e$i.com; done; setconf MaxScanFindings 2
MARK=$(evcount)
run --app-scan $W/many; is "findings limit" 1; has "findings limit" "The scan stopped after 2 findings"; has "findings limit" "Infected                    2"
ev "a scan the limit stopped says why in the event of its end" $MARK 'count($e) === 4 && $e[3]["Kind"] === "scan.finished" && strpos($e[3]["Detail"]["StopReason"], "The scan stopped after 2 findings") === 0'
setconf MaxScanFindings 1000; run --app-scan $W/many; is "the rest are found by the next scan" 1; has "the rest are found by the next scan" "Infected                    3"

# 11. Purge asks first, & a file removed for good is an event.
ID=$(ls $DATA/Quarantine | grep quarantined | sed 's/.quarantined//' | head -1)
MARK=$(evcount)
OUT=$(echo no | php $P --app-purge $ID 2>&1); ST=$?; is "purge refused" 1; has "purge refused" "Type YES to continue"; has "purge refused" "Cancelled"; yes "a refused purge removes nothing" "[ -e $DATA/Quarantine/$ID.quarantined ]"
yes "a purge that was refused kept no event" "[ \$(evcount) = $MARK ]"
OUT=$(echo YES | php $P --app-purge $ID 2>&1); ST=$?; is "purge confirmed" 0; has "purge confirmed" "Removed."; yes "a purge removes the file & its record" "[ ! -e $DATA/Quarantine/$ID.quarantined ] && [ ! -e $DATA/Quarantine/$ID.json ]"
ev "a file removed for good is one event, from the quarantine, of low severity, & names where the file came from" $MARK 'count($e) === 1 && $e[0]["Source"] === "quarantine" && $e[0]["Kind"] === "quarantine.purged" && $e[0]["Severity"] === "low" && $e[0]["Subject"]["QuarantineId"] === $a[0] && strpos(base64_decode($e[0]["Subject"]["PathEncoded"]), $a[1]."/") === 0 && $e[0]["Detail"] === array()' "$ID" "$W/many"
MARK=$(evcount)
run --app-purge $ID -y; is "purge twice" 1; has "purge twice" "holds nothing for"
run --app-purge; is "purge with no id" 2
run --app-restore; is "restore with no id" 2
run --app-restore ../../etc/passwd; is "restore with a path for an id" 1; has "restore with a path for an id" "not the identifier"
run --app-quarantine 20200101-000000-aaaaaaaaaaaa; is "show nothing" 2; has "show nothing" "holds no record"
yes "nothing that was refused or found nothing kept an event" "[ \$(evcount) = $MARK ]"
ID=$(ls $DATA/Quarantine | grep quarantined | sed 's/.quarantined//' | head -1); mkdir -p $W/elsewhere
run --app-restore $ID $W/elsewhere; is "restore into another folder" 0; yes "it is in the folder that was named" "[ \$(ls $W/elsewhere | wc -l) = 1 ]"
ev "a file put back somewhere else names where it went" $MARK 'count($e) === 1 && $e[0]["Kind"] === "quarantine.restored" && strpos(base64_decode($e[0]["Subject"]["PathEncoded"]), $a[0]."/") === 0' "$W/elsewhere"
run --app-restore $ID $W/nowhere; is "restore into a folder that is not there" 2
emptyq

# 12. One scan at a time. This application's own folders are never scanned.
( flock -x 9; sleep 4 ) 9>>$DATA/Scans/scan.lock &
MARK=$(evcount)
sleep 1; run --app-scan $W/clean; is "second scan" 2; has "second scan" "Another scan is running"; wait
yes "a scan refused because another runs is not an event" "[ \$(evcount) = $MARK ]"
run --app-scan $W/clean; is "after the first ends" 0
eicar $W/tree/sub/eicar.com; run --app-scan $W/tree/sub/eicar.com; is "quarantine one" 1
run --app-scan $DATA/Quarantine; is "the quarantine is not scanned" 0; has "the quarantine is not scanned" "one of this application's own folders"; has "the quarantine is not scanned" "Files read                  0"
run --app-scan $EV; is "the event record is not scanned" 0; has "the event record is not scanned" "one of this application's own folders"; has "the event record is not scanned" "Files read                  0"
run --app-scan $DATA/Reports; is "the reports are not scanned" 0; has "the reports are not scanned" "one of this application's own folders"; has "the reports are not scanned" "Files read                  0"
emptyq

# 13. Only root.
OUT=$(runuser -u www-data -- php $P --app-scan $W/clean 2>&1); ST=$?; is "not root" 1; has "not root" "only available to root"
OUT=$(runuser -u www-data -- php $P --app-quarantine 2>&1); ST=$?; is "not root, quarantine" 1
OUT=$(runuser -u www-data -- php $P --app-events 2>&1); ST=$?; is "not root, events" 1; has "not root, events" "only available to root"; lacks "not root, events" "scan.started"
OUT=$(runuser -u www-data -- php $P --app-event E20261116-153000-0123456789ab 2>&1); ST=$?; is "not root, one event" 1; has "not root, one event" "only available to root"
OUT=$(runuser -u www-data -- php $P -v 2>&1); ST=$?; has "version report for another account" "closed to every account but root"; has "version report for another account" "Event Core                  OK, "
yes "another account cannot open the event record" "! runuser -u www-data -- ls $EV"

# 14. -fp makes this application's folders, gives each to root alone, & names none as a folder that does not belong.
NAMED=$(logcount "are not sessions")
OUT=$(php $P -fp 2>&1 </dev/null); ST=$?; is "-fp" 0; lacks "-fp" "REFUSED"
yes "-fp names none of them as a folder that does not belong" "[ \"\$(logcount 'are not sessions')\" = \"$NAMED\" ]"
for f in Quarantine Reports Scans Events; do yes "$f is root's & 0700" "[ \"\$(stat -c '%U %G %a' $DATA/$f)\" = 'root root 700' ]"; done
run -v; is "-v" 0; has "-v" "Quarantine                  OK, holds"; has "-v" "Events                      OK, holds"; lacks "-v" "check(s) failed"

# 15. A browser is refused in one sentence, in plain text, & is sent no cookie. This needs Apache with mod_php, running.
if curl -s -o /dev/null http://localhost/ 2>/dev/null; then
  OUT=$(curl -s -i http://localhost/HRProprietary/HRProtect/protectCore.php); ST=0
  has "web request" "HTTP/1.1 403"; has "web request" "Content-Type: text/plain"; has "web request" "This server offers no web interface."; lacks "web request" "Set-Cookie"; lacks "web request" "Warning"; lacks "web request" "Fatal"
  OUT=$(curl -s -i -X POST -d 'Token1=a&Token2=b' "http://localhost/HRProprietary/HRProtect/protectCore.php?--app-events=7"); has "web request cannot run a command" "HTTP/1.1 403"; lacks "web request cannot run a command" "scan.started"
else echo "  SKIPPED  the web tests, because no web server answers on localhost. There is no network in here."; fi

# 16. What an operator types is sanitized before it is used. A path is taken whole or refused whole, & is never changed.
ODD="$W/Odd Folder [x] (1) & more.PHP"; mkdir -p "$ODD"; echo odd > "$ODD/file one.php"
MARK=$(evcount)
run --app-scan "$ODD"; is "a path sanitize() would change is scanned as it is named" 0; has "a path sanitize() would change is scanned as it is named" "Scanning $ODD with"; has "a path sanitize() would change is scanned as it is named" "Files read                  1"
ev "& its events name it as it is named" $MARK 'count($e) === 2 && $e[0]["Subject"]["Path"] === $a[0] && base64_decode($e[1]["Subject"]["PathEncoded"]) === $a[0]' "$ODD"
run "--app-scan=$ODD"; is "the same path after an equal sign" 0; has "the same path after an equal sign" "Files read                  1"
OUT=$(cd "$W" && php $P --app-scan clean 2>&1 </dev/null); ST=$?; is "a path typed from where the operator stands" 0; has "a path typed from where the operator stands" "Scanning $W/clean with"
REFUSED=$(logcount 'was refused, because what followed it is not something a path or a name may hold')
MARK=$(evcount)
run --app-scan "$W/clean"$'\n'"Infected    forged"; is "a line break in a path" 2; has "a line break in a path" "What followed --app-scan was refused."; lacks "a line break in a path" "Scanning"; lacks "a line break in a path" "forged"
run --app-scan "$W/clean"$'\x1b[2J'; is "an escape in a path" 2; yes "the escape is not printed back" "! (echo \"\$OUT\" | grep -q \$'\\x1b')"
run --app-scan "phar://$W/clean"; is "a stream wrapper" 2; has "a stream wrapper" "was refused"; lacks "a stream wrapper" "Scanning"
run --app-scan "file://$W/clean"; is "a stream wrapper that names a real folder" 2; lacks "a stream wrapper that names a real folder" "Scanning"
run --app-scan "PHP://filter/resource=$W/clean/one.txt"; is "a stream wrapper in capitals" 2
run --app-scan 'data:text/plain,hello'; is "data:" 2; has "data:" "was refused"
run --app-scan "$W/clean" "all"$'\n'; is "a scanner's name is trimmed by the kernel" 0
run --app-scan "$W/clean" "al"$'\n'"l"; is "a line break inside a scanner's name" 2; has "a line break inside a scanner's name" "was refused"
run --app-scan "$(php -r 'echo "/".implode("/", array_fill(0, 21, str_repeat("a", 200)));')"; is "a path longer than PHP opens" 2; has "a path longer than PHP opens" "was refused"
yes "each refusal is logged as a warning, & nothing typed is logged with it" "[ \"\$(logcount 'was refused, because what followed it is not something a path or a name may hold')\" = \"$((REFUSED+8))\" ] && ! grep -q 'forged' $DATA/Engine/HRProtect_Cli_*"
yes "& nothing typed that way reached the event record" "! grep -q 'forged' $EV/Events-*.jsonl"
mkdir -p "$W/rel/phar:/x"; echo inside > "$W/rel/phar:/x/inside.txt"
OUT=$(cd "$W/rel" && php $P --app-scan phar://x 2>&1 </dev/null); ST=$?; is "a folder that is really named phar: is still refused as it stands" 2
OUT=$(cd "$W/rel" && php $P --app-scan ./phar://x 2>&1 </dev/null); ST=$?; is "& is scanned with ./ before it" 0; has "& is scanned with ./ before it" "Files read                  1"
run --app-scan.php "$W/clean"; is "a command sanitize() would have to change" 2; has "a command sanitize() would have to change" "What was typed is not a command."; lacks "a command sanitize() would have to change" "Scanning"
run '--app-scan;' "$W/clean"; is "another" 2; lacks "another" "Scanning"
run --APP-SCAN "$W/clean"; is "a command is matched without regard to case" 0
eicar $W/tree/sub/eicar.com; run --app-scan $W/tree/sub/eicar.com; is "one file to put back" 1
ID=$(ls $DATA/Quarantine | grep quarantined | sed 's/.quarantined//' | head -1); mkdir -p "$W/put back here"
run --app-restore $ID "$W/put"$'\n'"back here"; is "a folder holding a line break" 2; has "a folder holding a line break" "was refused"
run --app-restore $ID "phar://$W/put back here"; is "a folder that is a stream" 2
yes "a refused folder put the file nowhere" "[ ! -e $W/tree/sub/eicar.com ] && [ ! -e \"$W/put back here/eicar.com\" ] && [ -e $DATA/Quarantine/$ID.quarantined ]"
run --app-restore $ID "$W/put back here"; is "a folder whose name holds a space" 0; has "a folder whose name holds a space" "Put back at $W/put back here/eicar.com"
emptyq

# 17. Versions. -v reports what each file declares, every pin matches what ships, & a pin refuses the Engine as the kit distributes it.
declared() { grep -o "^\$$2 = 'v[0-9.]*u\?r\?'" $A/$1 | grep -o "[0-9][0-9.]*u\?r\?"; }
run -v; is "-v" 0
has "-v names the application's version" "HRProtect $(declared Resources/versionInfo.php Version)"
has "-v names the kernel's version" "Kernel     $(declared Resources/Kernel/kernel.php KernelVersion), requires $(declared Resources/Kernel/kernel.php KernelVersion)"
has "-v names the Engine's version" "Engine     $(declared Resources/Engine/engine.php EngineVersion), requires $(declared Resources/Engine/engine.php EngineVersion)"
has "-v names the Setup Core's version" "Setup Core                  OK, $(declared Resources/Engine/Cores/setupCore.php SetupCoreVersion)"
has "-v names the Workflow Core's version" "Workflow Core               OK, $(declared Resources/Engine/Cores/workflowCore.php WorkflowCoreVersion)"
has "-v names the Event Core's version" "Event Core                  OK, $(declared Resources/Engine/Cores/eventCore.php EventCoreVersion)"
run --build --pins; is "every pin matches what ships" 0; has "every pin matches what ships" "0 would change, 0 cannot be built"
yes "the build finds the Event Core's pin & the file it is about" "echo \"\$OUT\" | grep -Eq '^  \\\$RequiredEventCoreVersion +$(declared Resources/Engine/Cores/eventCore.php EventCoreVersion) +$(declared Resources/Engine/Cores/eventCore.php EventCoreVersion) +OK\$'"
if [ -n "$KIT" ] && [ -f "$KIT/Resources/Kernel/kernel.php" ]; then
  KEEP=/tmp/hrprotect-e2e-keep; mkdir -p $KEEP
  cp -a $A/Resources/Kernel/kernel.php $A/Resources/Engine/engine.php $A/Resources/Engine/Cores/setupCore.php $KEEP/
  cp "$KIT/Resources/Kernel/kernel.php" $A/Resources/Kernel/kernel.php
  run --app-scan $W/clean; is "the kit's kernel is refused" 1; has "the kit's kernel is refused" "HRProtect-28007"; lacks "the kit's kernel is refused" "Scanning"
  cp -a $KEEP/kernel.php $A/Resources/Kernel/kernel.php
  cp "$KIT/Resources/Engine/engine.php" $A/Resources/Engine/engine.php
  run --app-scan $W/clean; is "the kit's Engine is not loaded" 1; has "the kit's Engine is not loaded" "needs the Engine, which is not loaded"; lacks "the kit's Engine is not loaded" "Scanning"
  run --app-events; is "nor does it list an event" 1; has "nor does it list an event" "needs the Engine, which is not loaded"
  cp -a $KEEP/engine.php $A/Resources/Engine/engine.php
  cp "$KIT/Resources/Engine/Cores/setupCore.php" $A/Resources/Engine/Cores/setupCore.php
  run -v; has "the kit's Setup Core is refused" "Setup Core                  FAILED, reports"; has "the kit's Setup Core is refused" "check(s) failed"
  run -fp; has "nothing is installed by a Setup Core that was refused" "The Setup Core component is unavailable."
  cp -a $KEEP/setupCore.php $A/Resources/Engine/Cores/setupCore.php
  run -v; is "the installed components are back" 0; lacks "the installed components are back" "FAILED"
else echo "  SKIPPED  the pin refusals, because no starter kit was named after the tree"; fi

# 18. A scan in the background is started by name, watched, stopped, & leaves nothing behind. A signal to end stops a scan as a request does.
# Whether a scan is running, by what --app-scan-status says of one that is. Until v0.0.7 this looked for "is running", which "No scan is running."
# holds as well, so it always answered that one was. Each wait for a scan to end then lasted its whole two minutes, & no check of this could fail.
scanisrunning() { php $P --app-scan-status 2>&1 </dev/null | grep -Eq '^The scan [0-9]{8}-[0-9]{6}-[a-f0-9]{12} is running'; }
waitforend() { for i in $(seq 1 480); do scanisrunning || break; sleep 0.25; done; }
waitforscanner() { for i in $(seq 1 240); do pgrep -x clamscan >/dev/null || break; sleep 0.25; done; }
leftinscans() { ls $DATA/Scans | tr '\n' ' '; }
scanid() { echo "$OUT" | grep -o 'The scan [0-9a-f-]* of' | awk '{print $3}'; }
# What a scanner that is running holds open, one thing to a line, with what it reads from named last. It is empty where none was caught running.
# It is handed how pgrep finds the scanner itself, which is the program inside the sandbox & neither the shell nor the sandbox that started it.
scannerholds() { for i in $(seq 1 600); do C=$(pgrep "$@" | head -1); if [ -n "$C" ]; then H=$(ls -l /proc/$C/fd 2>/dev/null | awk 'NR>1 {print $NF}'); I=$(readlink /proc/$C/fd/0 2>/dev/null); if [ -n "$H" ] && [ -n "$I" ]; then echo "$H"; echo "reads from $I"; break; fi; fi; sleep 0.03; done; }
workerpid() { php $P --app-scan-status 2>&1 </dev/null | awk '/^  Process/ {print $2}'; }
# Sends one process a signal, & only where what it was handed is the number of a process other than the first. It fails a check otherwise & sends nothing.
sendsignal() { case "$2" in ''|*[!0-9]*|0|1) bad "there is a scan to send $1 to" "what was found in its place: [$2]";; *) ok; kill -$1 $2;; esac; }
run --app-scan $W/clean --detach; is "a small scan in the background" 0; has "a small scan in the background" "was started in the background."; has "a small scan in the background" "Its log is $DATA/Engine/HRProtect_Worker-"; SID=$(scanid); waitforend
MARK=$(evcount)
run --app-scan-status; has "a small scan in the background" "No scan is running. The last one, $SID, ended with status 0."; has "a small scan in the background" "Files read                  3"
ev "a scan in the background keeps its events as one in the foreground does, & says it is one" 0 'count(array_filter($e, function ($x) use ($a) { return isset($x["Subject"]["ScanId"]) && $x["Subject"]["ScanId"] === $a[0]; })) === 2 && count(array_filter($e, function ($x) use ($a) { return $x["Kind"] === "scan.started" && $x["Subject"]["ScanId"] === $a[0] && $x["Detail"]["Detached"] === TRUE; })) === 1 && count(array_filter($e, function ($x) use ($a) { return $x["Kind"] === "scan.finished" && $x["Subject"]["ScanId"] === $a[0] && $x["Severity"] === "info"; })) === 1' "$SID"
eicar $W/tree/sub/eicar.com; run --app-scan $W/tree/sub/eicar.com --detach; is "a scan in the background that finds something" 0; SID=$(scanid); waitforend
run --app-scan-status; has "a scan in the background that finds something" "ended with status 1."; has "a scan in the background that finds something" "Infected                    1"; has "a scan in the background that finds something" "Quarantined                 1"
yes "what it found is in its own log, as a warning" "grep -q 'WARNING!!!.*infected' $DATA/Engine/HRProtect_Worker-${SID}_*"
ev "& in the event record, kept by the worker" 0 'count(array_filter($e, function ($x) use ($a) { return $x["Kind"] === "file.infected" && $x["Subject"]["ScanId"] === $a[0] && $x["Detail"]["Outcome"] === "quarantined"; })) === 1' "$SID"
emptyq
if [ $HAVECLAM = 1 ]; then
  php -r 'for ($i = 0; $i < 20000; $i++) { $d = $argv[1]."/".($i % 40); if (!is_dir($d)) mkdir($d, 0755, TRUE); file_put_contents($d."/f".$i.".txt", "file ".$i); }' $W/big
  run --app-scan $W/big clamav --detach; is "a scan in the background" 0; has "a scan in the background" "was started in the background."; has "a scan in the background" "--app-scan-stop"
  SID=$(scanid); WPID=$(workerpid)
  yes "its identifier is a date, a time & twelve hexadecimal digits" "echo '$SID' | grep -Eq '^[0-9]{8}-[0-9]{6}-[a-f0-9]{12}\$'"
  yes "the worker is handed its identifier & no path" "ps -o args= -p $WPID | grep -qF -- '--app-scan-worker $SID' && ! (ps -eo args | grep -F -- '--app-scan-worker' | grep -v grep | grep -qF -- '$W')"
  yes "the worker leads a session of its own & has no terminal" "[ \"\$(ps -o sid= -p $WPID | tr -d ' ')\" = '$WPID' ] && [ \"\$(ps -o tty= -p $WPID | tr -d ' ')\" = '?' ]"
  run --app-scan-status; is "status of a scan that is running" 0; has "status of a scan that is running" "The scan $SID is running, in the background."; has "status of a scan that is running" "Scanned                     $W/big"; has "status of a scan that is running" "Scanners                    clamav"
  OUT=$(scannerholds -x clamscan); ST=0
  has "a scanner was caught while it ran, & reads from nothing" "reads from /dev/null"
  lacks "a scanner is handed no logfile of root's" "$DATA/Engine"; lacks "a scanner is handed no lock of root's" "$DATA/Scans"; lacks "a scanner is handed nothing in the quarantine or the reports" "$DATA/Quarantine"; lacks "a scanner is handed nothing in the quarantine or the reports" "$DATA/Reports"; lacks "a scanner is handed nothing of the event record" "$EV"
  yes "the state is root's & 0600, & the job was taken" "[ \"\$(stat -c '%U %a' $DATA/Scans/scan.state)\" = 'root 600' ] && ! (ls $DATA/Scans | grep -q '^job-')"
  MARK=$(evcount)
  run --app-scan $W/clean; is "a second scan is refused while one runs" 2; has "a second scan is refused while one runs" "Another scan is running"
  run --app-scan $W/clean --detach; is "& so is a second in the background" 2; has "& so is a second in the background" "Another scan is running"; lacks "& so is a second in the background" "was started"
  yes "the one that was refused wrote no job, & neither kept an event" "! (ls $DATA/Scans | grep -q '^job-') && [ \$(evcount) = $MARK ]"
  run --app-events; is "the record is read while a scan is writing to it" 0; has "the record is read while a scan is writing to it" "scan.started"
  run --app-scan-stop 20200101-000000-aaaaaaaaaaaa; is "a request that names another scan stops nothing" 2; has "a request that names another scan stops nothing" "The scan that is running is $SID, & not 20200101-000000-aaaaaaaaaaaa."
  yes "the scan is still running" "scanisrunning"
  run --app-scan-stop $SID; is "a scan is stopped by its name" 0; has "a scan is stopped by its name" "The scan $SID was asked to stop."; has "a scan is stopped by its name" "It has stopped, with status 3."
  run --app-scan-status; is "status of a scan that was stopped" 0; has "status of a scan that was stopped" "No scan is running. The last one, $SID, ended with status 3."; has "status of a scan that was stopped" "The scan was stopped by an administrator."
  yes "its report is named for it, says why it stopped, & calls nothing clean that no scanner judged" "php -r '\$r = json_decode(file_get_contents(\$argv[1]), TRUE); exit((is_array(\$r) && \$r[\"Id\"] === \$argv[2] && \$r[\"Detached\"] === TRUE && \$r[\"ExitStatus\"] === 3 && strpos(\$r[\"StopReason\"], \"stopped by an administrator\") !== FALSE && \$r[\"Tally\"][\"Clean\"] + \$r[\"Tally\"][\"Incomplete\"] === \$r[\"Tally\"][\"Read\"]) ? 0 : 1);' $DATA/Reports/Scan-$SID.json $SID"
  ev "a scan that was stopped ends with an event of medium severity that says why" 0 'count(array_filter($e, function ($x) use ($a) { return $x["Kind"] === "scan.finished" && $x["Subject"]["ScanId"] === $a[0] && $x["Severity"] === "medium" && $x["Detail"]["Status"] === 3 && strpos($x["Detail"]["StopReason"], "stopped by an administrator") !== FALSE; })) === 1' "$SID"
  yes "it left nothing staged, no request & no job" "[ \"\$(leftinscans)\" = 'scan.lock scan.state ' ]"
  yes "it logged to a file of its own" "grep -q 'began with clamav, as $SID' $DATA/Engine/HRProtect_Worker-${SID}_* && grep -q 'The scan $SID was stopped by an administrator before it had read everything' $DATA/Engine/HRProtect_Worker-${SID}_*"
  yes "what it did is not in the log every other command shares, & who asked it to stop is" "! grep -q 'began with clamav, as $SID' $DATA/Engine/HRProtect_Cli_* && grep -q 'The scan $SID was asked to stop' $DATA/Engine/HRProtect_Cli_*"
  yes "no worker is left" "! pgrep -f -- '--app-scan-worker' >/dev/null"
  run --app-scan-stop; is "with no scan running there is nothing to stop" 0; has "with no scan running there is nothing to stop" "No scan is running."
  # A scan at a terminal reads from the terminal, & its scanner must not. A file stands in for the terminal here.
  echo typed > $W/typed.txt
  php $P --app-scan $W/big clamav < $W/typed.txt > $W/foreground.out 2>&1 &
  OUT=$(scannerholds -x clamscan); ST=0
  has "the scanner of a scan in the foreground was caught while it ran, & reads from nothing" "reads from /dev/null"; lacks "it is not handed what the scan reads from" "$W/typed.txt"; lacks "nor a logfile of root's" "$DATA/Engine"; lacks "nor the lock" "$DATA/Scans"; lacks "nor the event record" "$EV"
  run --app-scan-stop; is "a scan in the foreground is stopped from another terminal" 0; wait
  OUT=$(cat $W/foreground.out); has "& says why it stopped" "The scan was stopped by an administrator."
  # ScanCore is over too soon to be caught on small files, so it is handed one large one.
  mkdir -p $W/large; head -c 150000000 /dev/zero > $W/large/zeros.bin
  php $P --app-scan $W/large scancore < $W/typed.txt > $W/foreground2.out 2>&1 &
  OUT=$(scannerholds -f '^php /res/ScanCore\.php'); ST=0
  has "ScanCore was caught while it ran, & reads from nothing" "reads from /dev/null"; lacks "ScanCore is not handed what the scan reads from" "$W/typed.txt"; lacks "nor a logfile of root's" "$DATA/Engine"; lacks "nor the lock" "$DATA/Scans"; lacks "nor the event record" "$EV"
  wait; OUT=$(cat $W/foreground2.out); has "& the large file is read & is clean" "Clean                       1"
  if php -r 'exit(function_exists("pcntl_signal") && function_exists("pcntl_async_signals") ? 0 : 1);'; then
    run --app-scan $W/big clamav --detach; is "a scan to send TERM" 0; SID=$(scanid); WPID=$(workerpid); sleep 2
    sendsignal TERM "$WPID"; for i in $(seq 1 240); do kill -0 $WPID 2>/dev/null || break; sleep 0.25; done
    run --app-scan-status; has "a scan sent TERM stops itself" "The last one, $SID, ended with status 3."; has "a scan sent TERM stops itself" "The scan was sent the signal TERM & stopped."
    yes "it wrote its report & left nothing staged" "[ -f $DATA/Reports/Scan-$SID.json ] && [ \"\$(leftinscans)\" = 'scan.lock scan.state ' ]"
    yes "its log says which signal" "grep -q 'The scan $SID was sent the signal TERM & stopped before it had read everything' $DATA/Engine/HRProtect_Worker-${SID}_*"
    ev "& so does the event of its end" 0 'count(array_filter($e, function ($x) use ($a) { return $x["Kind"] === "scan.finished" && $x["Subject"]["ScanId"] === $a[0] && $x["Severity"] === "medium" && strpos($x["Detail"]["StopReason"], "sent the signal TERM") !== FALSE; })) === 1' "$SID"
    # Ctrl+C reaches every process of the terminal's foreground group. The scan is given a group of its own here, & the group is sent INT.
    setsid php $P --app-scan $W/big clamav > $W/foreground3.out 2>&1 < /dev/null &
    for i in $(seq 1 80); do scanisrunning && break; sleep 0.25; done; sleep 2
    FPID=$(workerpid)
    # A group is signalled only where it is the scan's own, so nothing here can ever signal the group these tests run in.
    if echo "$FPID" | grep -Eq '^[0-9]+$' && [ "$FPID" -gt 1 ] && [ "$(ps -o pgid= -p $FPID | tr -d ' ')" = "$FPID" ] && [ "$(ps -o pgid= -p $$ | tr -d ' ')" != "$FPID" ]; then ok; kill -INT -- -$FPID; else bad "the scan in the foreground leads a process group of its own"; fi
    for i in $(seq 1 240); do kill -0 $FPID 2>/dev/null || break; sleep 0.25; done; wait
    OUT=$(cat $W/foreground3.out); ST=0
    has "a scan interrupted at a terminal stops itself" "The scan was sent the signal INT & stopped."; has "a scan interrupted at a terminal stops itself" "The report is at $DATA/Reports/Scan-"; has "a scan interrupted at a terminal stops itself" "Summary"
    yes "it left nothing staged either" "[ \"\$(leftinscans)\" = 'scan.lock scan.state ' ]"
    waitforscanner
  else echo "  SKIPPED  the signal tests, because this PHP has no pcntl"; fi
  run --app-scan $W/big clamav --detach; is "a scan to kill" 0; SID=$(scanid); WPID=$(workerpid); sleep 2
  sendsignal KILL "$WPID"; sleep 0.5
  run --app-scan-status; is "status of a scan that was killed" 0; has "status of a scan that was killed" "No scan is running. The last one, $SID, ended without finishing & wrote no report."
  yes "a killed scan wrote no report" "[ ! -e $DATA/Reports/Scan-$SID.json ]"
  ev "a killed scan kept the event of its beginning & none of its end, & the record is whole" 0 'count(array_filter($e, function ($x) use ($a) { return is_array($x) && isset($x["Subject"]["ScanId"]) && $x["Subject"]["ScanId"] === $a[0]; })) === 1 && count(array_filter($e, "is_array")) === count($e)' "$SID"
  waitforscanner
  run --app-scan $W/clean; is "the next scan runs" 0
  yes "& removes what the killed one left" "[ \"\$(leftinscans)\" = 'scan.lock scan.state ' ]"
fi
REFUSED=$(logcount 'because something was typed after a flag')
run --app-scan $W/clean --detach all; is "a scanner typed after --detach" 2; has "a scanner typed after --detach" "-y, --detach & --probe are typed last"; lacks "a scanner typed after --detach" "Scanning"; lacks "a scanner typed after --detach" "was started"
run --app-purge -y 20261116-064500-0123456789ab; is "an identifier typed after -y" 2; has "an identifier typed after -y" "-y, --detach & --probe are typed last"
yes "each is logged as a warning" "[ \"\$(logcount 'because something was typed after a flag')\" = \"$((REFUSED+2))\" ]"
run --app-scan $W/clean all --DETACH; is "--detach after the scanner, in capitals" 0; has "--detach after the scanner, in capitals" "was started in the background."; waitforend
run --app-scan --detach; is "--detach & nothing to scan" 2; has "--detach & nothing to scan" "Name the file or the folder to scan."
run --app-scan $W/gone --detach; is "--detach & a path that is not there" 2; has "--detach & a path that is not there" "does not exist"; lacks "--detach & a path that is not there" "was started"
run --app-scan $W/clean nosuchscanner --detach; is "--detach & a scanner that is not installed" 2; lacks "--detach & a scanner that is not installed" "was started"
yes "nothing that was refused wrote a job" "! (ls $DATA/Scans | grep -q '^job-')"
run --app-scan-worker 20261116-064500-0123456789ab; is "a worker nobody wrote a job for" 2; has "a worker nobody wrote a job for" "There is no such job."
run --app-scan-worker ../../etc/passwd; is "a worker handed a path" 2; lacks "a worker handed a path" "Scanning"
OUT=$(runuser -u www-data -- php $P --app-scan-status 2>&1); ST=$?; is "status is root's alone" 1; has "status is root's alone" "only available to root"
OUT=$(runuser -u www-data -- php $P --app-scan-stop 2>&1); ST=$?; is "stopping is root's alone" 1
OUT=$(runuser -u www-data -- php $P --app-scan $W/clean --detach 2>&1); ST=$?; is "starting one in the background is root's alone" 1; lacks "starting one in the background is root's alone" "was started"
run -h; has "the help names the commands" "--app-scan-status"; has "the help names the commands" "--app-scan-stop"; has "the help names the commands" "--detach"; has "the help names the commands" "--app-events [DAYS] [SEVERITY]"; has "the help names the commands" "--app-event ID"; has "the help names the commands" "ABOUT_EVENTS.txt"; lacks "the help does not name the worker" "app-scan-worker"

# 19. Reading the event record.
mkdir -p $W/read/sub; echo fine > $W/read/fine.txt; eicar $W/read/sub/eicar.com
run --app-scan $W/read; is "a scan to read back" 1
run --app-events; is "--app-events" 0; has "--app-events" "Events of the last 1 day(s), info & above, oldest first."; has "--app-events" "scan.started"; has "--app-events" "A scan found $W/read/sub/eicar.com infected & quarantined it as"; has "--app-events" "event(s) are shown."
LISTED=$(echo "$OUT" | grep -c '^  E[0-9]\{8\}-[0-9]\{6\}-[a-f0-9]\{12\}  ')
yes "it lists every event the record holds for the day, & no more than 500" "[ $LISTED -gt 20 ] && [ $LISTED -le 500 ] && { [ $LISTED = \$(evcount) ] || [ $LISTED = 500 ]; }"
EID=$(echo "$OUT" | grep -F "A scan found $W/read/sub/eicar.com infected" | tail -1 | awk '{print $1}')
run --app-events high; is "a severity alone" 0; has "a severity alone" "Events of the last 1 day(s), high & above"; has "a severity alone" "$EID"; lacks "a severity alone" "scan.started"; lacks "a severity alone" "quarantine.purged"
run --app-events 7 critical; is "days & a severity" 0; has "days & a severity" "Events of the last 7 day(s), critical & above"; has "days & a severity" "No event matched."; has "days & a severity" "0 event(s) are shown."
run --app-events=3; is "the = form" 0; has "the = form" "Events of the last 3 day(s), info & above"
run --app-events 2 MEDIUM; is "a severity in capitals" 0; has "a severity in capitals" "Events of the last 2 day(s), medium & above"; has "a severity in capitals" "quarantine.restored"; lacks "a severity in capitals" "quarantine.purged"
for typed in 0 3661 -3 7.5 seven; do run --app-events $typed; is "--app-events $typed" 2; has "--app-events $typed" "What followed --app-events was refused."; lacks "--app-events $typed" "scan.started"; done
run --app-events 7 urgent; is "a severity nobody ranks" 2; has "a severity nobody ranks" "Days are a whole number from 1 to 3660"
run --app-events high low; is "two severities" 2
run --app-event $EID; is "--app-event" 0
yes "it prints one event whole, as JSON, & the event is the one that was asked for" "echo \"\$OUT\" | php -r '\$r = json_decode(stream_get_contents(STDIN), TRUE); exit((is_array(\$r) && count(\$r) === 13 && \$r[\"Id\"] === \$argv[1] && \$r[\"Kind\"] === \"file.infected\" && base64_decode(\$r[\"Subject\"][\"PathEncoded\"]) === \$argv[2]) ? 0 : 1);' $EID $W/read/sub/eicar.com"
run --app-event; is "no identifier" 2; has "no identifier" "Name the event to show."
run --app-event nonsense; is "what is no identifier" 2; has "what is no identifier" "nonsense is not the identifier of an event."
run --app-event "$EID;"; is "an identifier sanitize() would change" 2; has "an identifier sanitize() would change" "is not the identifier of an event."
run --app-event E20200101-000000-0123456789ab; is "an event of a day with no file" 2; has "an event of a day with no file" "The event record holds no event E20200101-000000-0123456789ab."
run --app-event ../../etc/passwd; is "a path for an identifier" 2; lacks "a path for an identifier" "root:"
BEFOREREAD=$(cat $EV/Events-*.jsonl | md5sum)
run --app-events 3660; is "ten years of days" 0
yes "reading changed nothing" "[ \"\$(cat $EV/Events-*.jsonl | md5sum)\" = \"$BEFOREREAD\" ]"
emptyq

# 20. The Event Core switched off, detached, refused & unable. A scan does & exits the same in each.
setconf RecordEvents FALSE
MARK=$(evcount); WARNED=$(logcount 'The event record is neither written to nor read')
eicar $W/read/sub/eicar.com
run --app-scan $W/read; is "a scan with the record switched off" 1; has "a scan with the record switched off" "quarantined as"
yes "it kept no event, & said nothing about a record that was switched off on purpose" "[ \$(evcount) = $MARK ] && [ \"\$(logcount 'The event record is neither written to nor read')\" = \"$WARNED\" ]"
run -v; is "-v with the record switched off" 0; has "-v with the record switched off" "Event Core                  SWITCHED OFF, so nothing is recorded"; has "-v with the record switched off" "Event record                --Record Events-- in config.php"; lacks "-v with the record switched off" "check(s) failed"
run --app-events; is "--app-events with the record switched off" 2; has "--app-events with the record switched off" "The event record cannot be read, because the Event Core is off. --Record Events-- is FALSE in config.php."
run --app-event $EID; is "--app-event with the record switched off" 2
setconf RecordEvents TRUE; emptyq

mv $A/Resources/Engine/Cores/eventCore.php /tmp/eventCore.php.detached
MARK=$(evcount); WARNED=$(logcount 'The event record is neither written to nor read by this command, because the Event Core is detached. Resources/Engine/Cores/eventCore.php is not installed.')
eicar $W/read/sub/eicar.com
run --app-scan $W/read; is "a scan with the Event Core detached" 1; has "a scan with the Event Core detached" "quarantined as"; has "a scan with the Event Core detached" "Summary"
yes "it kept no event, & warned once though it had three to keep" "[ \$(evcount) = $MARK ] && [ \"\$(logcount 'The event record is neither written to nor read by this command, because the Event Core is detached. Resources/Engine/Cores/eventCore.php is not installed.')\" = \"$((WARNED+1))\" ]"
run -v; is "-v with the Event Core detached" 0; has "-v with the Event Core detached" "Event Core                  FAILED, not installed, so nothing is recorded. Resources/Engine/Cores/eventCore.php is not installed."; has "-v with the Event Core detached" "1 check(s) failed"
run --app-events; is "--app-events with the Event Core detached" 2; has "--app-events with the Event Core detached" "The event record cannot be read, because the Event Core is detached."
run --app-quarantine; is "the quarantine is listed without it" 0; has "the quarantine is listed without it" "1 file(s) are quarantined"
ID=$(ls $DATA/Quarantine | grep quarantined | sed 's/.quarantined//' | head -1)
run --app-restore $ID; is "a file is put back without it" 0
run --app-scan $W/read --detach; is "a scan in the background runs without it" 0; waitforend
run --app-scan-status; has "a scan in the background runs without it" "ended with status 1."
run --build --pins; is "the build says the pin has nothing to be about" 1; has "the build says the pin has nothing to be about" "CANNOT BUILD, nothing matching Resources/Engine/Cores/eventCore.php declares EventCoreVersion"
yes "nothing was kept through any of it" "[ \$(evcount) = $MARK ]"
mv /tmp/eventCore.php.detached $A/Resources/Engine/Cores/eventCore.php; emptyq

cp -a $A/Resources/Engine/Cores/eventCore.php /tmp/eventCore.php.kept
sed -i "s/^\$EventCoreVersion = 'v[0-9.]*u\?r\?';/\$EventCoreVersion = 'v9.9.9';/" $A/Resources/Engine/Cores/eventCore.php
MARK=$(evcount)
run --app-scan $W/clean; is "a scan with an Event Core of another version" 0
yes "it kept no event, & the core was refused by its version" "[ \$(evcount) = $MARK ] && [ \"\$(logcount 'because the Event Core is refused. It reports v9.9.9 & the application requires v')\" = 1 ]"
run -v; has "-v with an Event Core of another version" "Event Core                  FAILED, refused, so nothing is recorded. It reports v9.9.9 & the application requires v"; has "-v with an Event Core of another version" "1 check(s) failed"
run --app-events; is "--app-events with an Event Core of another version" 2; has "--app-events with an Event Core of another version" "because the Event Core is refused."
cp -a /tmp/eventCore.php.kept $A/Resources/Engine/Cores/eventCore.php
run -v; lacks "the Event Core is back" "check(s) failed"

chmod 0755 $EV
MARK=$(evcount)
run --app-scan $W/clean; is "a scan with an Events folder others can open" 0
yes "it kept no event, & said the core was unable & why" "[ \$(evcount) = $MARK ] && [ \"\$(logcount \"because the Event Core is unable. $EV can be opened by an account other than root. Run -fp as root.\")\" = 1 ]"
run -v; has "-v with an Events folder others can open" "Events                      FAILED, OPEN TO ANOTHER ACCOUNT at $EV, run -fp as root"
run --app-events; is "--app-events with an Events folder others can open" 2; has "--app-events with an Events folder others can open" "because the Event Core is unable."
OUT=$(php $P -fp 2>&1 </dev/null); ST=$?; is "-fp" 0
yes "-fp gave the Events folder back to root alone" "[ \"\$(stat -c '%U %G %a' $EV)\" = 'root root 700' ]"
MARK=$(evcount); run --app-scan $W/clean; is "a scan after -fp" 0
yes "& events are kept again" "[ \$(evcount) = $((MARK+2)) ]"

TODAY=$EV/Events-$(date -u +%Y%m%d).jsonl
chmod 0640 $TODAY
MARK=$(evcount); FAILED=$(logcount 'An event could not be written to the event record')
eicar $W/read/sub/eicar.com
run --app-scan $W/read; is "a scan with a record others can read" 1; has "a scan with a record others can read" "quarantined as"
yes "it kept no event, & warned once though three could not be written" "[ \$(evcount) = $MARK ] && [ \"\$(logcount 'An event could not be written to the event record, & no other that cannot be is said by this command. An event was not kept, because')\" = \"$((FAILED+1))\" ]"
run --app-events; is "a record others can read is not read either" 2; has "a record others can read is not read either" "could not be read."; lacks "a record others can read is not read either" "No event matched."
chmod 0600 $TODAY; emptyq

# 21. A scan that cannot start is an event, in the foreground & in the background.
chmod 0755 $DATA/Scans
MARK=$(evcount)
run --app-scan $W/clean; is "a scan that cannot start" 2; has "a scan that cannot start" "The scan could not start. $DATA/Scans can be opened by an account other than root."
run --app-scan $W/clean --detach; is "nor in the background" 2; has "nor in the background" "The scan could not start."; lacks "nor in the background" "was started"
ev "each is one event of medium severity, & the second says it was to run in the background" $MARK 'count($e) === 2 && $e[0]["Kind"] === "scan.failed" && $e[0]["Severity"] === "medium" && $e[0]["Detail"]["Detached"] === FALSE && $e[1]["Kind"] === "scan.failed" && $e[1]["Detail"]["Detached"] === TRUE && strpos($e[1]["Summary"], "could not start in the background. ") !== FALSE && base64_decode($e[0]["Subject"]["PathEncoded"]) === $a[0]' "$W/clean"
chmod 0700 $DATA/Scans
run --app-scan $W/clean; is "a scan once the folder is root's alone again" 0

# 22. A config.php of v0.0.2 gains the setting by --config --repair, & is refused until then.
cp -a $CONF /tmp/config.php.kept
sed -i '/--Record Events--/,/^\$RecordEvents = TRUE;$/d' $CONF; sed -i "s/^\$ConfigVersion = 'v[0-9.]*';/\$ConfigVersion = 'v0.0.2';/" $CONF
yes "the config.php is now as v0.0.2 shipped it" "! grep -q 'RecordEvents' $CONF && grep -q \"^\\\$ConfigVersion = 'v0.0.2';\" $CONF"
run --app-scan $W/clean; is "a scan with a config.php of v0.0.2" 1; has "a scan with a config.php of v0.0.2" "HRProtect-28000"; has "a scan with a config.php of v0.0.2" "Missing Variables: RecordEvents"; lacks "a scan with a config.php of v0.0.2" "Scanning"
OUT=$(echo YES | php $P --config --repair 2>&1); ST=$?; is "--config --repair" 0; has "--config --repair" "This will ADD 1 setting(s)"; has "--config --repair" "\$RecordEvents = TRUE"
# The version a repair gives a config.php is the one protectCore.php requires of one, which is not the application's own from v0.0.4.
required() { grep -o "^ *[$]$1 = 'v[0-9.]*'" $P | head -1 | grep -o "[0-9][0-9.]*"; }
yes "protectCore.php says which version of config.php it requires" "[ -n \"$(required RequiredConfigVersion)\" ]"
yes "the setting is there, as shipped, & the version is the one this core requires" "grep -q '^\$RecordEvents = TRUE;' $CONF && grep -q \"^\\\$ConfigVersion = 'v$(required RequiredConfigVersion)';\" $CONF"
MARK=$(evcount); run --app-scan $W/clean; is "a scan after the repair" 0
yes "& it keeps its events" "[ \$(evcount) = $((MARK+2)) ]"

# 23. A scanner that is not working is set aside by a scan. ClamAV with no signature database finishes nothing & says so of every
# file, the file of this application's own included. Every check in this section was added for v0.0.4.
if [ $HAVECLAM = 1 ]; then
  ASIDE="It left 3 file(s) in a row unfinished, & then could not judge a file of this application's own."
  mkdir -p $W/aside; for n in $(seq -w 1 30); do echo "plain $n" > $W/aside/f$n.txt; done
  run --app-scan $W/aside all; is "thirty clean files & two scanners that work" 0; has "thirty clean files & two scanners that work" "Clean                       30"; has "thirty clean files & two scanners that work" "Judged by fewer scanners    0"; has "thirty clean files & two scanners that work" "Scanner runs                2"
  mv /var/lib/clamav/hrprotect-test.hdb /tmp/hrprotect-test.hdb.aside
  MARK=$(evcount); WARNED=$(logcount 'The clamav scanner is not working & was set aside by the scan')
  run --app-scan $W/aside all; is "a scan beside a scanner that is not working" 3
  has "a scan beside a scanner that is not working" "Files read                  30"; has "a scan beside a scanner that is not working" "Clean                       0"; has "a scan beside a scanner that is not working" "Judged by fewer scanners    28"; has "a scan beside a scanner that is not working" "Not read in full            2"
  has "it ran the scanners eleven times, where it ran them fifty-nine before" "Scanner runs                11"
  has "it says which scanner it set aside, & why" "The clamav scanner was set aside. $ASIDE"
  has "the two files that scanner left unfinished before it was asked are findings" "Incomplete  $W/aside/f01.txt"; has "the two files that scanner left unfinished before it was asked are findings" "Incomplete  $W/aside/f02.txt"; lacks "& no other file is" "Incomplete  $W/aside/f03.txt"
  lacks "the file of this application's own is no finding" "hrprotect-scanner-check.txt"
  REPORT=$(echo "$OUT" | grep -o 'The report is at .*' | sed 's/^The report is at //')
  yes "the log was told once, as a warning" "[ \"\$(logcount 'The clamav scanner is not working & was set aside by the scan')\" = \"$((WARNED+1))\" ]"
  yes "its report names the scanner it set aside & why, & counts what was judged without it" "php -r '\$r = json_decode(file_get_contents(\$argv[1]), TRUE); exit((is_array(\$r) && \$r[\"ExitStatus\"] === 3 && \$r[\"Scanners\"] === array(\"scancore\", \"clamav\") && \$r[\"SetAside\"] === array(\"clamav\" => \$argv[2]) && \$r[\"Tally\"][\"Partial\"] === 28 && \$r[\"Tally\"][\"Clean\"] === 0 && \$r[\"Tally\"][\"ScannerRuns\"] === 11 && count(\$r[\"Findings\"]) === 2 && \$r[\"StopReason\"] === \"\") ? 0 : 1);' \"$REPORT\" \"$ASIDE\""
  ev "the scanner that was set aside is an event of medium severity between the two of the scan" $MARK 'count($e) === 3 && $e[1]["Kind"] === "scanner.setaside" && $e[1]["Source"] === "scan" && $e[1]["Severity"] === "medium" && $e[1]["Subject"] === array("Scanner" => "clamav", "ScanId" => $e[0]["Subject"]["ScanId"]) && $e[1]["Detail"] === array("Unfinished" => 3, "ProbeVerdict" => "incomplete", "ScannersLeft" => array("scancore")) && $e[1]["Summary"] === "The clamav scanner is not working & was set aside by a scan, which goes on without it. ".$a[0]' "$ASIDE"
  ev "the scan ends with an event of medium severity that counts what was judged by fewer scanners" $MARK '$e[2]["Kind"] === "scan.finished" && $e[2]["Severity"] === "medium" && $e[2]["Detail"]["Status"] === 3 && $e[2]["Detail"]["Tally"]["Partial"] === 28 && $e[2]["Detail"]["Tally"]["Clean"] === 0 && substr($e[2]["Summary"], -54) === " Fewer scanners than were asked for judged 28 of them."'
  run --app-scan-status; is "status after a scan that set a scanner aside" 0; has "status after a scan that set a scanner aside" "ended with status 3."; has "status after a scan that set a scanner aside" "Judged by fewer scanners    28"
  yes "nothing is left staged, the file of this application's own included" "[ \"\$(leftinscans)\" = 'scan.lock scan.state ' ]"

  MARK=$(evcount); RAISED=$(logcount 'HRProtect-50006')
  run --app-scan $W/aside clamav; is "a scan whose only scanner is not working" 3
  has "it stops, & says nothing was called clean" "The clamav scanner is not working & no other was running, so the scan stopped. Nothing it had not judged was called clean."
  has "it calls nothing clean" "Clean                       0"; has "it calls nothing clean" "Judged by fewer scanners    0"; has "it calls nothing clean" "Not read in full            30"
  has "it ran the scanner ten times & no more" "Scanner runs                10"
  yes "error 50006 was raised once" "[ \"\$(logcount 'HRProtect-50006')\" = \"$((RAISED+1))\" ]"
  ev "a scanner set aside with no other left is an event of high severity, & the scan says why it stopped" $MARK 'count($e) === 3 && $e[1]["Kind"] === "scanner.setaside" && $e[1]["Severity"] === "high" && $e[1]["Detail"] === array("Unfinished" => 3, "ProbeVerdict" => "incomplete", "ScannersLeft" => array()) && $e[2]["Kind"] === "scan.finished" && $e[2]["Detail"]["Status"] === 3 && strpos($e[2]["Detail"]["StopReason"], "The clamav scanner is not working & no other was running") === 0 && $e[2]["Detail"]["Tally"]["Incomplete"] === 30'
  run --app-events 1 high; is "--app-events lists a scanner that was set aside" 0; has "--app-events lists a scanner that was set aside" "high      scanner.setaside      The clamav scanner is not working & no other was running, so the scan was stopped."
  yes "nothing is left staged after a scan that stopped so" "[ \"\$(leftinscans)\" = 'scan.lock scan.state ' ]"

  clamthreat $W/aside/f31.bin
  run --app-scan $W/aside all; is "a scanner that is not working cannot say what only it would have known, & the scan does not exit 0" 3; lacks "a scanner that is not working cannot say what only it would have known, & the scan does not exit 0" "Infected: f31.bin"; has "a scanner that is not working cannot say what only it would have known, & the scan does not exit 0" "Judged by fewer scanners    29"
  mv /tmp/hrprotect-test.hdb.aside /var/lib/clamav/hrprotect-test.hdb
  run --app-scan $W/aside all; is "the next scan trusts the scanner again, & it finds what it knows" 1; has "the next scan trusts the scanner again, & it finds what it knows" "clamav: Infected: f31.bin (HRProtect.Test.Threat.UNOFFICIAL)"; has "the next scan trusts the scanner again, & it finds what it knows" "Judged by fewer scanners    0"; has "the next scan trusts the scanner again, & it finds what it knows" "Clean                       30"
  emptyq
fi

# 24. Which parts of HRProtect are watching. Every check in this section was added for v0.0.5.
# Looking runs nothing. --probe hands each scanner a file of this application's own & loads the code of the quarantine.
# What can only be asked of ClamAV is asked where this run has it. Everything else is asked either way.
pv() { grep -o "^ *[$]PipelineVersion = 'v[0-9.]*'" $A/Resources/Pipelines/$1/pipelineConfig.php | head -1 | grep -o "[0-9][0-9.]*"; }
row() { printf '    %-15s %-9s %-9s %-9s %s' "$1" "$2" "$3" "$4" "$5"; }
EVV=$(grep -o "^ *[$]EventCoreVersion = 'v[0-9.]*u\?r\?'" $A/Resources/Engine/Cores/eventCore.php | head -1 | grep -o "[0-9][0-9.]*u\?r\?")
SCV=$(pv ScanCore); CLV=$(pv ClamAV); QUV=$(pv Quarantine)
NOTDEFAULT="It is not the default scanner, so a scan runs it only where it is named, or with all."
JUDGED="It judged a file of this application's own."
WHOLE="Every part that is switched on is ready."
LOCKED="Another scan is running, or  --app-coverage --probe  is, & one of them runs at a time."
NOSCANNER="No scanner is ready for a scan that names none. --Default Virus Scanner-- in config.php is"
SEEPARTS="Run  --app-coverage  to see each part."
# From v0.0.8. The row of the check on a schedule, as it is where systemd is not running, which is in here, & as ABOUT_COVERAGE.txt shows it,
# which is as a server that runs systemd prints it before a timer is installed.
NOSYSTEMDCHECK="systemd is not running on this server, so nothing HRProtect writes looks at these parts on a schedule.  sudo php protectCore.php --app-coverage-scheduled  looks once."
NOTINSTALLEDCHECK="Its timer is not installed, so a part that stops watching is found when somebody asks.  sudo php protectCore.php --setup --install-service  writes it."
yes "each part says which version it is" "[ -n \"$EVV\" ] && [ -n \"$SCV\" ] && [ -n \"$CLV\" ] && [ -n \"$QUV\" ]"
# Says whether what a command printed is what a document shows it printing, to the letter. Each is read from a file, & nothing is written.
cat > /tmp/shown.php <<'SHOWN'
<?php
$document = (string)file_get_contents($argv[1]);
$printed = (string)file_get_contents($argv[2]);
$shown = '';
if (preg_match('/\nWhat is printed, as HRProtect is shipped, on a server that has ClamAV:\n(.*?)\nEach line is a part,/s', $document, $found) !== 1) exit(2);
foreach (explode("\n", $found[1]) as $line) {
  $line = (strpos($line, '  ') === 0 ? substr($line, 2) : $line);
  # From v0.0.8. The document shows the row of the check on a schedule as a server that runs systemd prints it. That row is held to the
  # fourth value to the letter, & what was printed is held to the third in its place, because systemd is not running where this is run.
  if (isset($argv[3], $argv[4]) && strpos($line, '    Scheduled check ') === 0) { if ($line !== $argv[4]) exit(3); $line = $argv[3]; }
  $shown .= $line."\n"; }
exit(trim($shown, "\n") === trim($printed, "\n") ? 0 : 1);
SHOWN

MARK=$(evcount); NOTWHOLE=$(logcount 'Coverage is not whole'); LEFT=$(leftinscans)
run --app-coverage; is "--app-coverage as HRProtect is shipped" 0
has "it lists the default scanner" "$(row ScanCore scanner ready $SCV 'It is the default scanner.')"
has "it lists the quarantine" "$(row Quarantine file ready $QUV 'A file a scan finds infected is quarantined.')"
has "it lists the Event Core" "$(row 'Event Core' core ready $EVV 'What is done & found is recorded.')"
has "it lists the check on a schedule, from v0.0.8, as off, & says systemd is not running" "$(row 'Scheduled check' timer off - "$NOSYSTEMDCHECK")"
has "it lists each under what it works for" "  This machine"; has "it lists each under what it works for" "  The blue team"
lacks "it lists nothing under what no part works for" "This server"; lacks "it lists nothing under what no part works for" "This network"; lacks "it lists nothing under what no part works for" "Not placed"
has "it says every part that is switched on is ready" "$WHOLE"
has "it says how to have each part tried" "  php protectCore.php --app-coverage --probe    Also hands each scanner a file to judge, & loads every other pipeline."
yes "looking ran nothing: the scan folder is as it was, no event was kept & nothing was warned of" "[ \"\$(leftinscans)\" = \"$LEFT\" ] && [ \$(evcount) = $MARK ] && [ \"\$(logcount 'Coverage is not whole')\" = \"$NOTWHOLE\" ]"
if [ $HAVECLAM = 1 ]; then
  has "it lists a scanner that is not the default as off" "$(row ClamAV scanner off $CLV "$NOTDEFAULT")"
  printf '%s\n' "$OUT" > /tmp/coverage.out
  CHECKHERE="$(row 'Scheduled check' timer off - "$NOSYSTEMDCHECK")"; CHECKSHOWN="$(row 'Scheduled check' timer off - "$NOTINSTALLEDCHECK")"
  if php /tmp/shown.php $A/Documentation/ABOUT_COVERAGE.txt /tmp/coverage.out "$CHECKHERE" "$CHECKSHOWN" >/dev/null 2>&1; then ok; else bad "what it prints is what ABOUT_COVERAGE.txt shows, to the letter, but for the row of the check, which the document shows as a server that runs systemd prints it" "$OUT"; fi
  if php /tmp/shown.php $A/Documentation/ABOUT_COVERAGE.txt /tmp/coverage.out "$CHECKHERE" "$CHECKSHOWN." >/dev/null 2>&1; then bad "the row of the check the document shows is held to the letter as well"; else ok; fi
  if php /tmp/shown.php $A/Documentation/ABOUT_COVERAGE.txt /tmp/coverage.out >/dev/null 2>&1; then bad "without that row put in its place, what is printed in here is not what the document shows"; else ok; fi
  printf '%s\n' "$OUT" | sed 's/ready/READY/' > /tmp/coverage.changed
  if php /tmp/shown.php $A/Documentation/ABOUT_COVERAGE.txt /tmp/coverage.changed "$CHECKHERE" "$CHECKSHOWN" >/dev/null 2>&1; then bad "& the check that says so can fail"; else ok; fi
else has "a scanner that is off without its tools says so" "$(row ClamAV scanner off $CLV "$NOTDEFAULT It cannot run without ")"; fi

run --app-coverage --probe; is "--app-coverage --probe" 0
has "ScanCore judged the file of this application's own" "$(row ScanCore scanner ready $SCV "It is the default scanner. $JUDGED")"
has "the code of the quarantine loads" "$(row Quarantine file ready $QUV 'A file a scan finds infected is quarantined. Its code loads.')"
has "it says every part that is switched on is ready" "$WHOLE"; lacks "with --probe it does not say how to ask for --probe" "Also hands each scanner a file"
yes "nothing --probe made is left, & no event was kept" "[ \"\$(leftinscans)\" = 'scan.lock scan.state ' ] && [ \$(evcount) = $MARK ]"
run --app-scan-status; is "what the last scan wrote down is still what the status command says" 0; has "nothing --probe did is taken for a scan that is running" "No scan is running."; has "nothing --probe did is taken for a scan that ended" "ended with status"

if [ $HAVECLAM = 1 ]; then
  run --app-coverage --probe; has "ClamAV judged the file too, though it is off" "$(row ClamAV scanner off $CLV "$NOTDEFAULT $JUDGED")"
  # ClamAV with no signature database is installed, pinned & judges nothing. Looking cannot tell, & --probe can.
  mv /var/lib/clamav/hrprotect-test.hdb /tmp/hrprotect-test.hdb.probe
  run --app-coverage; is "looking does not find a scanner that has no signatures" 0; has "looking does not find a scanner that has no signatures" "$WHOLE"
  WARNED=$(logcount 'Coverage is not whole. ClamAV is unable.')
  run --app-coverage --probe; is "--probe finds it, though the scanner is off" 1
  has "--probe finds it, though the scanner is off" "$(row ClamAV scanner unable $CLV "It could not judge a file of this application's own, & called it incomplete.")"
  has "it names the part that is not watching" "Coverage is not whole. ClamAV is unable."; lacks "it does not say every part is ready" "$WHOLE"
  has "the scanner that works still judged" "$(row ScanCore scanner ready $SCV "It is the default scanner. $JUDGED")"
  yes "that is a warning in the log, once" "[ \"\$(logcount 'Coverage is not whole. ClamAV is unable.')\" = \"$((WARNED+1))\" ]"
  yes "nothing is left staged after a scanner that judged nothing" "[ \"\$(leftinscans)\" = 'scan.lock scan.state ' ]"
  setconf DefaultVirusScanner "'all'"
  run --app-coverage; is "with every scanner the default, looking calls it ready" 0; has "with every scanner the default, looking calls it ready" "$(row ClamAV scanner ready $CLV 'Every scanner is the default, so a scan runs it.')"
  run --app-coverage --probe; is "& --probe still finds it" 1; has "& --probe still finds it" "Coverage is not whole. ClamAV is unable."
  setconf DefaultVirusScanner "'clamav'"
  run --app-coverage --probe; is "where it is the only default, no scanner is ready" 1; has "where it is the only default, no scanner is ready" "$NOSCANNER clamav."
  setconf DefaultVirusScanner "'scancore'"
  mv /tmp/hrprotect-test.hdb.probe /var/lib/clamav/hrprotect-test.hdb
  run --app-coverage --probe; is "with its signatures back --probe finds nothing wanting" 0; has "with its signatures back --probe finds nothing wanting" "$WHOLE"
fi

# A default no scanner goes by leaves every scanner off. A scan that names none does not start, & one that names a scanner says coverage was not whole.
setconf DefaultVirusScanner "'clamv'"
run --app-coverage; is "a default no scanner goes by" 1; has "a default no scanner goes by" "  $NOSCANNER clamv."; has "a default no scanner goes by" "$(row ScanCore scanner off $SCV "$NOTDEFAULT")"; has "a default no scanner goes by" "Coverage is not whole."
run --app-scan $W/clean; is "a scan that names no scanner does not start" 2
run --app-scan $W/clean scancore; is "a scan that names one runs, & exits as it would have" 0
has "it says in a note that coverage was not whole, & why" "  Not every part of HRProtect was watching as this scan began. $NOSCANNER clamv. $SEEPARTS"
setconf DefaultVirusScanner "'scancore'"

# A pipeline the contract accepts that is not installed is detached, whatever config.php asks of it.
mv $A/Resources/Pipelines/ClamAV/pipelineConfig.php /tmp/pipelineConfig.php.detached
run --app-coverage; is "a pipeline the contract accepts that is not installed" 1
has "a pipeline the contract accepts that is not installed" "$(row ClamAV pipeline detached - 'Resources/Pipelines/ClamAV/pipelineConfig.php is not installed.')"; has "a pipeline the contract accepts that is not installed" "Coverage is not whole. ClamAV is detached."
MARK=$(evcount)
run --app-scan $W/clean; is "a scan with a part detached exits as it would have" 0; has "a scan with a part detached exits as it would have" "Files read"
has "it says so in a note" "  Not every part of HRProtect was watching as this scan began. ClamAV is detached. $SEEPARTS"
REPORT=$(echo "$OUT" | grep -o 'The report is at .*' | sed 's/^The report is at //')
yes "its report holds every part as the scan began, & that coverage was not whole" "php -r '\$r = json_decode(file_get_contents(\$argv[1]), TRUE); \$c = \$r[\"Coverage\"] ?? NULL; exit((is_array(\$c) && \$c[\"Whole\"] === FALSE && \$c[\"Notes\"] === array() && count(\$c[\"Parts\"]) === 6 && \$c[\"Parts\"][5] === array(\"Part\" => \"Scheduled check\", \"Kind\" => \"timer\", \"Category\" => 4, \"State\" => \"off\", \"Version\" => \"\", \"Note\" => \$argv[count(\$argv) - 1]) && \$c[\"Parts\"][4] === array(\"Part\" => \"Scheduled scan\", \"Kind\" => \"timer\", \"Category\" => 1, \"State\" => \"off\", \"Version\" => \"\", \"Note\" => \"No path is set in --Scheduled Scan Paths--, so no scan is scheduled.\") && \$c[\"Parts\"][0][\"Part\"] === \"ScanCore\" && \$c[\"Parts\"][0][\"State\"] === \"ready\" && \$c[\"Parts\"][1] === array(\"Part\" => \"ClamAV\", \"Kind\" => \"pipeline\", \"Category\" => 1, \"State\" => \"detached\", \"Version\" => \"\", \"Note\" => \"Resources/Pipelines/ClamAV/pipelineConfig.php is not installed.\") && \$c[\"Parts\"][3][\"Part\"] === \"Event Core\" && \$c[\"Parts\"][3][\"Category\"] === 4 && \$r[\"ExitStatus\"] === 0 && count(\$r[\"Notes\"]) === 1) ? 0 : 1);' $REPORT \"$NOSYSTEMDCHECK\""
yes "the scan kept its two events, as it would have" "[ \$(evcount) = $((MARK+2)) ]"
mv /tmp/pipelineConfig.php.detached $A/Resources/Pipelines/ClamAV/pipelineConfig.php

# A pipeline that is installed & is another version than the contract accepts is refused. Its version is read & nothing of it is run.
cp -a $A/Resources/Pipelines/ClamAV/pipelineConfig.php /tmp/pipelineConfig.php.kept
sed -i "s/^\$PipelineVersion = 'v[0-9.]*';/\$PipelineVersion = 'v9.9.9';/" $A/Resources/Pipelines/ClamAV/pipelineConfig.php
yes "the pipeline now reports another version" "[ \"\$(pv ClamAV)\" = '9.9.9' ]"
run --app-coverage; is "a pipeline of another version" 1
has "a pipeline of another version" "$(row ClamAV pipeline refused 9.9.9 "It reports v9.9.9 & the contract accepts v$CLV.")"; has "a pipeline of another version" "Coverage is not whole. ClamAV is refused."
cp -a /tmp/pipelineConfig.php.kept $A/Resources/Pipelines/ClamAV/pipelineConfig.php
run --app-coverage; is "the pipeline is back" 0

# A quarantine whose code is gone is kept by the Engine, which loads a pipeline only when something is sent to it. Looking cannot tell, & --probe can.
mv $A/Resources/Pipelines/Quarantine/pipeline.php /tmp/pipeline.php.gone
run --app-coverage; is "looking does not find a quarantine whose code is gone" 0
RAISED=$(logcount 'HRProtect-34002')
run --app-coverage --probe; is "--probe finds it" 1
has "--probe finds it" "$(row Quarantine file unable $QUV 'Its code could not be loaded. The log says why.')"; has "--probe finds it" "Coverage is not whole. Quarantine is unable."
yes "& the log says why, with the Engine's own error" "[ \"\$(logcount 'HRProtect-34002')\" = \"$((RAISED+1))\" ]"
mv /tmp/pipeline.php.gone $A/Resources/Pipelines/Quarantine/pipeline.php
run --app-coverage --probe; is "with its code back --probe finds nothing wanting" 0; has "with its code back --probe finds nothing wanting" "Its code loads."

# The Event Core, switched off & then detached. Off is not a fault, & detached is.
setconf RecordEvents FALSE
run --app-coverage; is "with the record switched off coverage is whole" 0; has "with the record switched off coverage is whole" "$(row 'Event Core' core off $EVV '--Record Events-- is FALSE in config.php.')"
setconf RecordEvents TRUE
mv $A/Resources/Engine/Cores/eventCore.php /tmp/eventCore.php.cover
run --app-coverage; is "with the Event Core detached it is not" 1
has "with the Event Core detached it is not" "$(row 'Event Core' core detached - 'Resources/Engine/Cores/eventCore.php is not installed.')"; has "with the Event Core detached it is not" "Coverage is not whole. Event Core is detached."
mv /tmp/eventCore.php.cover $A/Resources/Engine/Cores/eventCore.php

# A folder of a scan that another account can open. Looking says nothing of a folder, & --probe makes the folders ready as a scan does.
chmod 0755 $DATA/Reports
run --app-coverage; is "looking says nothing of how a folder stands" 0
run --app-coverage --probe; is "--probe finds a folder of a scan another account can open" 1
has "--probe finds a folder of a scan another account can open" "  No scanner was handed a file to judge. $DATA/Reports can be opened by an account other than root. Run -fp as root."; has "--probe finds a folder of a scan another account can open" "Coverage is not whole."; lacks "no scanner is said to have judged anything" "$JUDGED"
chmod 0700 $DATA/Reports

# While the lock that keeps two scans apart is held, --probe asks no scanner, says so, & exits 3 where nothing else was found wanting.
( flock -x 9; sleep 5 ) 9>>$DATA/Scans/scan.lock &
sleep 1
PUTOFF=$(logcount 'Coverage was asked for with --probe, & no scanner was handed a file.')
run --app-coverage --probe; is "--probe while the lock of a scan is held" 3
has "--probe while the lock of a scan is held" "  No scanner was handed a file to judge. $LOCKED"; has "--probe while the lock of a scan is held" "Every part that is switched on is ready, by what could be learned without handing a scanner a file."
lacks "no scanner is said to have judged anything" "$JUDGED"
yes "that is a warning in the log, once" "[ \"\$(logcount 'Coverage was asked for with --probe, & no scanner was handed a file.')\" = \"$((PUTOFF+1))\" ]"
run --app-coverage; is "looking is not kept waiting by the lock" 0
wait
run --app-coverage --probe; is "once the lock is free --probe asks again" 0

# What was typed.
run --app-coverage probe; is "a value typed after --app-coverage" 2; has "a value typed after --app-coverage" "--app-coverage takes no value, & --probe is its only flag."; lacks "a value typed after --app-coverage" "What is watching"
run --app-coverage=probe; is "a value joined on with an equal sign" 2; lacks "a value joined on with an equal sign" "What is watching"
run --app-coverage --probe all; is "a value typed after --probe" 2; has "a value typed after --probe" "-y, --detach & --probe are typed last"
run --app-coverage --PROBE; is "--probe in any case" 0; has "--probe in any case" "$JUDGED"
OUT=$(runuser -u www-data -- php $P --app-coverage --probe 2>&1); ST=$?; is "not root, coverage" 1; has "not root, coverage" "only available to root"; lacks "not root, coverage" "ScanCore"
run -h; has "the help lists the command" "--app-coverage              Say which parts of HRProtect are watching"; has "the help says what each exit status of it means" "Coverage exit status"; has "the help names the document" "Documentation/ABOUT_COVERAGE.txt"
yes "the document is installed" "[ -f $A/Documentation/ABOUT_COVERAGE.txt ]"

# A scan with every part watching says nothing of coverage, & its report holds it.
run --app-scan $W/clean; is "a scan with every part watching" 0; lacks "it says nothing of coverage" "Not every part"
REPORT=$(echo "$OUT" | grep -o 'The report is at .*' | sed 's/^The report is at //')
yes "its report holds every part as the scan began, & that coverage was whole" "php -r '\$r = json_decode(file_get_contents(\$argv[1]), TRUE); \$c = \$r[\"Coverage\"] ?? NULL; exit((is_array(\$c) && \$c[\"Whole\"] === TRUE && \$c[\"Notes\"] === array() && count(\$c[\"Parts\"]) === 6 && \$c[\"Parts\"][5] === array(\"Part\" => \"Scheduled check\", \"Kind\" => \"timer\", \"Category\" => 4, \"State\" => \"off\", \"Version\" => \"\", \"Note\" => \$argv[count(\$argv) - 1]) && \$c[\"Parts\"][4] === array(\"Part\" => \"Scheduled scan\", \"Kind\" => \"timer\", \"Category\" => 1, \"State\" => \"off\", \"Version\" => \"\", \"Note\" => \"No path is set in --Scheduled Scan Paths--, so no scan is scheduled.\") && \$c[\"Parts\"][0] === array(\"Part\" => \"ScanCore\", \"Kind\" => \"scanner\", \"Category\" => 1, \"State\" => \"ready\", \"Version\" => \$argv[2], \"Note\" => \"It is the default scanner.\") && \$c[\"Parts\"][2][\"Part\"] === \"Quarantine\" && \$c[\"Parts\"][3] === array(\"Part\" => \"Event Core\", \"Kind\" => \"core\", \"Category\" => 4, \"State\" => \"ready\", \"Version\" => \$argv[3], \"Note\" => \"What is done & found is recorded.\") && \$r[\"Notes\"] === array()) ? 0 : 1);' $REPORT $SCV $EVV \"$NOSYSTEMDCHECK\""

# 24b. A scan on a schedule. Every check in this section was added for v0.0.7.
# systemd is not running in here, so no unit is written & none is run. What systemd does with one is not tested by anything.
vrow() { printf '%-28s%s' "$1" "$2"; }
SCHED="The scan on a schedule scanned"
run -v; is "-v with no path set" 0; lacks "-v with no path set" "check(s) failed"
has "-v says the schedule is switched off" "$(vrow 'Scheduled scan' 'SWITCHED OFF, so nothing is scanned on a schedule')"
has "-v lists it with what is switched off, by its setting" "$(vrow 'Scan on a schedule' '--Scheduled Scan Paths-- in config.php')"
run --app-coverage; is "coverage with no path set" 0
has "coverage lists the schedule as off" "$(row 'Scheduled scan' timer off - 'No path is set in --Scheduled Scan Paths--, so no scan is scheduled.')"
run -h; has "the help lists the command" "--app-scan-scheduled        Scan every path --Scheduled Scan Paths-- names, as its timer does. Root only."
yes "a config.php as it is shipped holds both settings" "grep -q \"^\\\$ScheduledScanPaths = '';\" $CONF && grep -q \"^\\\$ScheduledScanCalendar = 'daily';\" $CONF"

# With no path set a run scans nothing, says so & is written down.
MARK=$(evcount); NOTHING=$(logcount 'The scan on a schedule scanned nothing. No path is set')
run --app-scan-scheduled; is "a run with no path set" 2
has "a run with no path set" "$SCHED nothing. No path is set in --Scheduled Scan Paths-- in config.php."; has "it says what sets a path" "sudo php protectCore.php --config    Sets --Scheduled Scan Paths--"; lacks "a run with no path set" "Scanning"
ev "it is one event of medium severity, which names no file" $MARK 'count($e) === 1 && $e[0]["Source"] === "schedule" && $e[0]["Kind"] === "schedule.finished" && $e[0]["Category"] === 1 && $e[0]["Severity"] === "medium" && $e[0]["Subject"] === array() && $e[0]["Detail"] === array("ExitStatus" => 2, "PathsAsked" => 0, "PathsScanned" => 0, "PathsWithFindings" => 0, "PathsNotReadInFull" => 0, "Stopped" => false)'
yes "it is a warning in the log, once" "[ \"\$(logcount 'The scan on a schedule scanned nothing. No path is set')\" = \"$((NOTHING+1))\" ]"
yes "the run is written down in the scan folder, in a file that is root's & 0600" "[ \"\$(stat -c '%U %a' $DATA/Scans/schedule.state)\" = 'root 600' ]"
yes "what is written down is six numbers & names no file" "php -r '\$r = json_decode(file_get_contents(\$argv[1]), TRUE); exit((is_array(\$r) && array_keys(\$r) === array(\"Record\", \"StartedAt\", \"EndedAt\", \"ExitStatus\", \"PathsAsked\", \"PathsScanned\") && \$r[\"ExitStatus\"] === 2) ? 0 : 1);' $DATA/Scans/schedule.state"
run --app-scan-scheduled $W/clean; is "a value typed after it" 2; has "a value typed after it" "--app-scan-scheduled takes no value."; lacks "a value typed after it" "Scanning"
OUT=$(runuser -u www-data -- php $P --app-scan-scheduled 2>&1); ST=$?; is "not root, a scan on a schedule" 1; has "not root, a scan on a schedule" "only available to root"

# Two paths, one of which holds a threat. Each is a scan like any other, & the run is one more event.
mkdir -p $W/sched/one/deep $W/sched/two; echo a > $W/sched/one/a.txt; echo d > $W/sched/one/deep/d.txt; echo b > $W/sched/two/b.txt; eicar $W/sched/two/eicar.com
setconf ScheduledScanPaths "'$W/sched/one, $W/sched/two/'"
MARK=$(evcount); REPORTS=$(ls $DATA/Reports | wc -l)
run --app-scan-scheduled; is "a run of two paths, one of which holds a threat" 1
has "it says what it is about to do" "Scanning 2 path(s) on the schedule."; has "it scans the first path" "Scanning $W/sched/one with"; has "it scans the second, without the slash it was written with" "Scanning $W/sched/two with"
has "it says how the run went" "$SCHED 2 of 2 path(s) & ended with status 1."; has "the file was quarantined, as config.php says" "quarantined as"
yes "each path left a report of its own" "[ \$(ls $DATA/Reports | wc -l) = $((REPORTS+2)) ]"
ev "the run keeps the events of each scan, & one of its own after them" $MARK 'count($e) === 6 && $e[0]["Kind"] === "scan.started" && $e[1]["Kind"] === "scan.finished" && $e[2]["Kind"] === "scan.started" && $e[3]["Kind"] === "file.infected" && $e[4]["Kind"] === "scan.finished" && $e[5]["Kind"] === "schedule.finished" && $e[5]["Severity"] === "low" && $e[0]["Subject"]["ScanId"] !== $e[2]["Subject"]["ScanId"]'
ev "the event of the run says what it was asked for & what it scanned" $MARK '$e[5]["Detail"] === array("ExitStatus" => 1, "PathsAsked" => 2, "PathsScanned" => 2, "PathsWithFindings" => 1, "PathsNotReadInFull" => 0, "Stopped" => false) && $e[5]["Summary"] === "The scan on a schedule scanned 2 of 2 path(s) & ended with status 1."'
yes "the scan folder holds the lock, the state of the last scan & how the run went, & nothing a scan read" "[ \"\$(leftinscans)\" = 'scan.lock scan.state schedule.state ' ]"
emptyq

# Where systemd is not running nothing HRProtect writes runs the schedule, so a schedule that was asked for is not watching, & every scan says so.
run --app-coverage; is "with a path set & no systemd, coverage is not whole" 1
has "the schedule is unable, & what runs it by hand is said" "$(row 'Scheduled scan' timer unable - 'systemd is not running on this server, so nothing HRProtect writes runs the schedule.  sudo php protectCore.php --app-scan-scheduled  runs it by hand. It last ran ')"
has "its row says how the last run went" ", scanned 2 of 2 path(s) & ended with status 1."; has "it is named as not watching" "Coverage is not whole. Scheduled scan is unable."
run -v; has "-v says the schedule is not watching" "$(vrow 'Scheduled scan' 'FAILED, NOT WATCHING, unable. systemd is not running on this server')"; has "-v counts it as a check that failed" "check(s) failed"; lacks "-v no longer lists it as switched off" "$(vrow 'Scan on a schedule' '--Scheduled Scan Paths--')"
run --app-scan $W/clean; is "a scan while the schedule is not watching" 0; has "it says so in a note" "Not every part of HRProtect was watching as this scan began. Scheduled scan is unable. $SEEPARTS"

# An entry that is not an absolute path, & a path that is not there. Neither is called clean.
setconf ScheduledScanPaths "'relative/entry, $W/sched/gone, $W/sched/one'"
PASSED=$(logcount 'The scan on a schedule passed over'); LEFTOUT=$(logcount 'The scan on a schedule was not given every path it was asked for.')
run --app-scan-scheduled; is "a run that left an entry out & passed a path over" 3
has "the entry is named" "was left out, because it is not an absolute path a scan could be given: relative/entry"; has "the path is named" "$W/sched/gone"; has "the path that could be scanned was" "Scanning $W/sched/one with"
has "it says one path of three was scanned" "$SCHED 1 of 3 path(s) & ended with status 3."
yes "each is a warning in the log" "[ \"\$(logcount 'The scan on a schedule passed over')\" = \"$((PASSED+1))\" ] && [ \"\$(logcount 'The scan on a schedule was not given every path it was asked for.')\" = \"$((LEFTOUT+1))\" ]"

# While another scan holds the lock a run does not wait. Nothing is scanned, & the status says so.
setconf ScheduledScanPaths "'$W/sched/one'"
( flock -x 9; sleep 5 ) 9>>$DATA/Scans/scan.lock &
sleep 1
run --app-scan-scheduled; is "a run while the lock of a scan is held" 2
has "a run while the lock of a scan is held" "The scan could not start. $LOCKED"; has "a run while the lock of a scan is held" "$SCHED 0 of 1 path(s) & ended with status 2."
wait
run --app-scan-scheduled; is "once the lock is free a run scans" 0; has "once the lock is free a run scans" "$SCHED 1 of 1 path(s) & ended with status 0."

# As a unit is started: with the few variables systemd gives a service that runs as root & no others, from the filesystem root,
# with nothing to read from & no terminal. It is the command line the service holds, & it is not systemd that starts it here.
OUT=$(cd / && env -i PATH=/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin HOME=/root LOGNAME=root USER=root SHELL=/bin/sh "$(command -v php)" $P --app-scan-scheduled 2>&1 </dev/null); ST=$?
is "a run with the environment of a unit" 0; has "a run with the environment of a unit" "Scanning $W/sched/one with"; has "a run with the environment of a unit" "$SCHED 1 of 1 path(s) & ended with status 0."

# A run whose every process is sent TERM, which is what  systemctl stop hrprotect-scan.service  sends. systemd signals each process of a
# service, & the scanner with them, where Ctrl+C reaches the scan alone. The scan that is running stops itself, writes its report, & the run
# ends there with status 3. ClamAV is the default scanner for this, because ScanCore is over too soon to be caught on small files.
# The run is given a session of its own. What is signalled is every process that descends from it or is in a session one of them leads,
# & only where that holds neither this script nor the first process, so nothing here can signal these tests.
runprocesses() { ps -eo pid=,ppid=,sid= | awk -v top="$1" '{ pid[$1] = 1; parent[$1] = $2; session[$1] = $3 } END { held[top] = 1; do { grew = 0; for (p in pid) if (!(p in held) && ((parent[p] in held) || (session[p] in held))) { held[p] = 1; grew = 1 } } while (grew); for (p in held) print p }'; }
if [ $HAVECLAM = 1 ] && [ -d $W/big ] && php -r 'exit(function_exists("pcntl_signal") && function_exists("pcntl_async_signals") ? 0 : 1);'; then
  WASSCANNER=$(grep '^\$DefaultVirusScanner = ' $CONF)
  setconf DefaultVirusScanner "'clamav'"; setconf ScheduledScanPaths "'$W/big, $W/sched/one'"
  MARK=$(evcount); REPORTS=$(ls $DATA/Reports | wc -l)
  setsid php $P --app-scan-scheduled > $W/scheduled-term.out 2>&1 < /dev/null &
  BGPID=$!
  for i in $(seq 1 80); do scanisrunning && break; sleep 0.25; done; sleep 2
  FPID=$(workerpid)
  PIDS=""; echo "$FPID" | grep -Eq '^[0-9]+$' && PIDS=$(runprocesses $FPID | sort -n | tr '\n' ' ')
  if [ -n "$PIDS" ] && [ "$FPID" -gt 1 ] && [ "$FPID" = "$BGPID" ] && [ "$(ps -o sid= -p $FPID | tr -d ' ')" = "$FPID" ] && [ "$(ps -o sid= -p $$ | tr -d ' ')" != "$FPID" ] && case " $PIDS " in *" 1 "*|*" $$ "*) false;; *) true;; esac; then ok; kill -TERM $PIDS 2>/dev/null
  else bad "the run on a schedule leads a session of its own, & its processes are its own" "run $BGPID, scanning $FPID, processes $PIDS"; fi
  wait $BGPID; ST=$?; OUT=$(cat $W/scheduled-term.out)
  is "a run whose every process was sent TERM" 3
  has "the scan that was running says which signal" "The scan was sent the signal TERM & stopped."; has "it still wrote its report" "The report is at $DATA/Reports/Scan-"
  has "the run says a scan of it was stopped" "$SCHED 1 of 2 path(s) & ended with status 3. A scan of it was stopped, & the run ended there."
  lacks "the path after it was not scanned" "Scanning $W/sched/one with"
  yes "one report was written, for the scan that was stopped" "[ \$(ls $DATA/Reports | wc -l) = $((REPORTS+1)) ]"
  yes "the run was written down as stopped short" "php -r '\$r = json_decode(file_get_contents(\$argv[1]), TRUE); exit((is_array(\$r) && \$r[\"ExitStatus\"] === 3 && \$r[\"PathsAsked\"] === 2 && \$r[\"PathsScanned\"] === 1) ? 0 : 1);' $DATA/Scans/schedule.state"
  ev "its last event is the run's, & says it was stopped" $MARK 'count($e) >= 3 && $e[count($e) - 1]["Kind"] === "schedule.finished" && $e[count($e) - 1]["Severity"] === "medium" && $e[count($e) - 1]["Detail"]["Stopped"] === true && $e[count($e) - 1]["Detail"]["ExitStatus"] === 3 && $e[count($e) - 1]["Detail"]["PathsScanned"] === 1'
  waitforscanner
  yes "nothing a scan staged is left, & no scan is running" "[ \"\$(leftinscans)\" = 'scan.lock scan.state schedule.state ' ] && ! scanisrunning"
  sed -i "s|^\$DefaultVirusScanner = .*;|$WASSCANNER|" $CONF
  NOWSCANNER=$(grep '^\$DefaultVirusScanner = ' $CONF)
  yes "the default scanner is the one it was" '[ -n "$WASSCANNER" ] && [ "$NOWSCANNER" = "$WASSCANNER" ]'
  setconf ScheduledScanPaths "'$W/sched/one'"
  run --app-scan-scheduled; is "the next run is not stopped by a signal the last was sent" 0
else echo "  SKIPPED  a run on a schedule that is sent TERM, because ClamAV or pcntl is not here"; fi

# --setup --install-service writes the units where systemd is running. In here it is not, so each is skipped & said to be, & that is no failure.
# Until v0.0.7 the command exited 1 for an application with no listener, which is every HRProtect. Documentation/Build/Tests/README_HRPROTECT.txt says how that was seen to fail.
OUT=$(php $P --setup --install-service 2>&1 </dev/null); ST=$?
is "--setup --install-service where systemd is not running" 0
has "it says the listener was skipped, because HRProtect has none" "Resource awareness is disabled."
has "it names the schedules of the application" "HRProtect schedules"; has "it says why no unit was written" "systemd is not running."
has "it says what then runs on no schedule" "Nothing here runs  protectCore.php --app-scan-scheduled  on a schedule."; lacks "nothing failed" "FAILED"
has "it says so of the check of coverage as well, from v0.0.8" "Nothing here runs  protectCore.php --app-coverage-scheduled  on a schedule."
yes "no unit of HRProtect's was written to this machine" "! ls /etc/systemd/system/hrprotect-* >/dev/null 2>&1"
OUT=$(php $P -fp 2>&1 </dev/null); ST=$?; is "-fp with a schedule that is not installed" 0; lacks "a repair says nothing of a schedule that is not installed" "HRProtect schedules"
# A calendar systemd cannot read falls back to daily, & that is said by whichever command asks.
setconf ScheduledScanCalendar "'every;day'"
FELLBACK=$(logcount 'is not one systemd reads, so the timer runs daily.')
OUT=$(php $P --setup --install-service 2>&1 </dev/null); ST=$?; is "--setup --install-service with a calendar nobody can read" 0
has "it says the calendar fell back" "The calendar of the timer scan, every;day, is not one systemd reads, so the timer runs daily."
yes "& that is a warning in the log" "[ \"\$(logcount 'is not one systemd reads, so the timer runs daily.')\" = \"$((FELLBACK+1))\" ]"
OUT=$(php $P -fp 2>&1 </dev/null); ST=$?; is "-fp with a calendar nobody can read" 0; has "a repair says it as well" "The calendar of the timer scan, every;day, is not one systemd reads, so the timer runs daily."
setconf ScheduledScanCalendar "'daily'"

# A config.php of v0.0.6 gains the three settings it lacks by --config --repair, & is refused until then. Two are of v0.0.7 & one is of v0.0.8.
cp -a $CONF /tmp/config.php.v007
sed -i '/--Scheduled Scan Paths--/,/^\$ScheduledCoverageCalendar = .*;$/d' $CONF; sed -i "s/^\$ConfigVersion = 'v[0-9.]*';/\$ConfigVersion = 'v0.0.3';/" $CONF
yes "the config.php is now as v0.0.6 shipped it" "! grep -q 'ScheduledScan' $CONF && ! grep -q 'ScheduledCoverage' $CONF && grep -q \"^\\\$ConfigVersion = 'v0.0.3';\" $CONF && grep -q '^\$RecordEvents = TRUE;' $CONF"
run --app-coverage; is "a command with a config.php of v0.0.6" 1; has "a command with a config.php of v0.0.6" "HRProtect-28000"; has "it names the first setting that is missing" "ScheduledScanPaths"; has "& the second" "ScheduledScanCalendar"; has "& the third, which is of v0.0.8" "ScheduledCoverageCalendar"; lacks "a command with a config.php of v0.0.6" "What is watching"
OUT=$(echo YES | php $P --config --repair 2>&1); ST=$?; is "--config --repair of a config.php of v0.0.6" 0; has "--config --repair of a config.php of v0.0.6" "This will ADD 3 setting(s)"
yes "the three settings are there as shipped, & the version is the one this core requires" "grep -q \"^\\\$ScheduledScanPaths = '';\" $CONF && grep -q \"^\\\$ScheduledScanCalendar = 'daily';\" $CONF && grep -q \"^\\\$ScheduledCoverageCalendar = 'hourly';\" $CONF && grep -q \"^\\\$ConfigVersion = 'v$(required RequiredConfigVersion)';\" $CONF"
run --app-coverage; is "a command after the repair" 0

# A release installed over this one brings its own config.php. The schedule is then empty again, & that is said.
# What was in use is kept with the installation that was replaced, & is put back by hand, repaired & used again.
setconf ScheduledScanPaths "'$W/sched/one'"
OUT=$(cd "$TREE" && php protectCore.php -fp 2>&1 </dev/null); ST=$?; is "-fp from the tree, over the installation" 0
has "it keeps the installation it replaced" "The installation it replaced is kept at $DATA/Last-Installed-Version."
yes "the config.php that was in use is kept there, with its path" "grep -q \"^\\\$ScheduledScanPaths = '$W/sched/one';\" $DATA/Last-Installed-Version/Resources/config.php"
yes "the config.php now in use is the one the tree carries, with no path set" "grep -q \"^\\\$ScheduledScanPaths = '';\" $CONF"
run --app-scan-scheduled; is "a run after it scans nothing, & says so" 2; has "a run after it scans nothing, & says so" "$SCHED nothing. No path is set"
cp $DATA/Last-Installed-Version/Resources/config.php $CONF
OUT=$(echo YES | php $P --config --repair 2>&1); ST=$?; is "--config --repair of the config.php that was kept" 0
OUT=$(php $P -fp 2>&1 </dev/null); ST=$?; is "-fp after it" 0; lacks "-fp after it" "REFUSED"
yes "the path is in use again, in a config.php that is root's & 0644" "grep -q \"^\\\$ScheduledScanPaths = '$W/sched/one';\" $CONF && [ \"\$(stat -c '%U %a' $CONF)\" = 'root 644' ]"
run --app-scan-scheduled; is "& a run scans it" 0; has "& a run scans it" "$SCHED 1 of 1 path(s) & ended with status 0."
setconf ScheduledScanPaths "''"
run --app-coverage; is "with no path set the schedule is off again, & coverage is whole" 0

# 24c. A check of coverage on a schedule. Every check in this section was added for v0.0.8.
# systemd is not running in here, so the row of the check says so, no unit is written & none is run. What is run is the command a timer would run.
# What confines the unit of the check is applied by systemd alone, so nothing in here applies it.
CHECKED="The check of coverage on a schedule"
FIRSTCHECK="This check has no earlier one to compare with, so it says nothing of what changed."
NOCHANGE="No part has stopped watching, & none has begun to, since the last check, on"
STATE=$DATA/Scans/coverage.state
setconf ScheduledScanPaths "''"
run -v; is "-v before a check has run" 0; lacks "-v before a check has run" "check(s) failed"
has "-v says the check on a schedule is switched off, & what looks once" "$(vrow 'Scheduled check' "SWITCHED OFF. $NOSYSTEMDCHECK")"
lacks "-v lists no setting that switches it on, because its timer does" "Coverage Calendar-- in config.php"
run -h; has "the help lists the command" "--app-coverage-scheduled    Look at each part as its timer does, & say which stopped watching since. Root only."
has "the help says which statuses it exits with" "--app-coverage-scheduled exits with 0, 1 or 2, as these say, & never with 3."
yes "the config.php the tree carries holds the calendar of the check, which is hourly, & so does the one in use" "grep -q \"^\\\$ScheduledCoverageCalendar = 'hourly';\" $TREE/Resources/config.php && grep -q \"^\\\$ScheduledCoverageCalendar = 'hourly';\" $CONF"
yes "no check has written anything down yet" "[ ! -e $STATE ]"

# The first check has nothing to compare with, & says so.
MARK=$(evcount); FIRST=$(logcount 'A check of coverage on a schedule had no earlier one to compare with'); LEFT=$(leftinscans)
run --app-coverage-scheduled; is "the first check" 0
has "it lists the parts as --app-coverage does" "What is watching, as HRProtect"; has "it lists the default scanner" "$(row ScanCore scanner ready $SCV 'It is the default scanner.')"
has "it lists itself, as off where systemd is not running" "$(row 'Scheduled check' timer off - "$NOSYSTEMDCHECK")"
has "it says it has no earlier check to compare with, & why" "  $FIRSTCHECK No check on a schedule has written down what it saw."; has "it says every part that is switched on is ready" "$WHOLE"
lacks "it does not say how to have each part tried, because it tries none" "--app-coverage --probe"
ev "it is one event, coverage.baseline, of category 4, which holds every part with its state" $MARK 'count($e) === 1 && $e[0]["Source"] === "coverage" && $e[0]["Kind"] === "coverage.baseline" && $e[0]["Category"] === 4 && $e[0]["Severity"] === "info" && $e[0]["Subject"] === array() && $e[0]["Detail"]["Whole"] === TRUE && count($e[0]["Detail"]["Parts"]) === 6 && $e[0]["Detail"]["Parts"][0] === array("Part" => "ScanCore", "State" => "ready") && $e[0]["Detail"]["Parts"][5] === array("Part" => "Scheduled check", "State" => "off") && $e[0]["Detail"]["Notice"] === "No check on a schedule has written down what it saw." && $e[0]["Summary"] === "A check of coverage had no earlier one to compare with. It listed 6 part(s) & found coverage whole."'
yes "it is a warning in the log, once" "[ \"\$(logcount 'A check of coverage on a schedule had no earlier one to compare with')\" = \"$((FIRST+1))\" ]"
yes "what it saw is written down in the scan folder, in a file that is root's & 0600" "[ \"\$(stat -c '%U %a' $STATE)\" = 'root 600' ] && [ \"\$(leftinscans)\" = \"coverage.state $LEFT\" ]"
yes "what is written down is four things, & each part by its name with its state" "php -r '\$r = json_decode(file_get_contents(\$argv[1]), TRUE); exit((is_array(\$r) && array_keys(\$r) === array(\"Record\", \"CheckedAt\", \"Whole\", \"Parts\") && \$r[\"Record\"] === 1 && \$r[\"Whole\"] === TRUE && count(\$r[\"Parts\"]) === 6 && \$r[\"Parts\"][2] === array(\"Part\" => \"Quarantine\", \"State\" => \"ready\")) ? 0 : 1);' $STATE"
run --app-events 1; is "--app-events after the first check" 0; has "the record lists it by its kind, with what it found" "coverage.baseline     A check of coverage had no earlier one to compare with. It listed 6 part(s) & found coverage whole."

# The next check finds nothing changed. It keeps no event & warns of nothing.
# The Engine gives every command of a terminal one warning, which says file operations are disabled for it. That one is not counted.
# From v0.0.9 it leaves out what a pipeline says where it runs on a lapsed approval as well, which the Engine says from the day after an approval expires.
warned() { cat $DATA/Engine/HRProtect_Cli_* 2>/dev/null | grep -F 'WARNING!!!' | grep -vF 'Its DEPENDENCY_APPROVALS.txt is due a fresh audit.' | grep -vcF 'CLI user detected. File operations are disabled.'; }
MARK=$(evcount); WARNED=$(warned)
run --app-coverage-scheduled; is "the next check" 0
has "it says nothing changed since the last check" "  $NOCHANGE "; lacks "it is no first check" "$FIRSTCHECK"; has "its own row says when a check last looked" "$NOSYSTEMDCHECK It last looked "
yes "it keeps no event & warns of nothing" "[ \$(evcount) = $MARK ] && [ \"\$(warned)\" = \"$WARNED\" ]"
yes "the count of warnings it is held to is a count that moves" "[ \"$WARNED\" -ge 1 ]"
run --app-coverage; is "--app-coverage after a check" 0; has "its row of the check says when a check last looked" "$NOSYSTEMDCHECK It last looked "; has "& what that check found" " & found coverage whole."

# What is typed after it, & who types it.
STATEBEFORE=$(cat $STATE); REFUSED=$(logcount 'The command --app-coverage-scheduled was refused, because it takes no value & no flag, & one was typed.')
run --app-coverage-scheduled probe; is "a value typed after it" 2; has "a value typed after it" "--app-coverage-scheduled takes no value & no flag."; lacks "a value typed after it" "What is watching"
run --app-coverage-scheduled --probe; is "--probe typed after it" 2; has "--probe typed after it" "It looks at each part & hands no scanner a file."; has "it says what does hand each scanner a file" "php protectCore.php --app-coverage --probe"; lacks "--probe typed after it" "What is watching"
yes "neither wrote anything down or left anything in the scan folder, & each is a warning in the log" "[ \"\$(cat $STATE)\" = '$STATEBEFORE' ] && [ \"\$(leftinscans)\" = \"coverage.state $LEFT\" ] && [ \"\$(logcount 'The command --app-coverage-scheduled was refused, because it takes no value & no flag, & one was typed.')\" = \"$((REFUSED+2))\" ]"
OUT=$(runuser -u www-data -- php $P --app-coverage-scheduled 2>&1); ST=$?; is "not root, a check on a schedule" 1; has "not root, a check on a schedule" "only available to root"; lacks "not root, a check on a schedule" "What is watching"

# A part somebody switched off stopped watching. It is said once, as a warning & an event, & coverage is whole all the same.
# The quarantine is off where neither a file a scan finds infected nor one it finds suspicious is quarantined, & the second is not as shipped.
WASACTION=$(grep '^\$InfectedFileAction = ' $CONF)
yes "a file a scan finds suspicious is reported & left where it is, as shipped" "grep -q \"^\\\$SuspiciousFileAction = 'report';\" $CONF"
setconf InfectedFileAction "'report'"
MARK=$(evcount); LOST=$(logcount 'A part stopped watching. Quarantine was ready')
run --app-coverage-scheduled; is "a check after the quarantine was switched off" 0
has "it says the quarantine stopped watching" "  Quarantine stopped watching. It was ready at the last check, on "; has "& what its row says of it" ", & is off. config.php says every file a scan finds is reported & left where it is."
has "coverage is whole all the same, because off is somebody's choice" "$WHOLE"
ev "it is one event, coverage.lost, of medium severity & of the category the quarantine works for" $MARK 'count($e) === 1 && $e[0]["Kind"] === "coverage.lost" && $e[0]["Source"] === "coverage" && $e[0]["Category"] === 1 && $e[0]["Severity"] === "medium" && $e[0]["Subject"] === array("Part" => "Quarantine") && $e[0]["Detail"]["From"] === "ready" && $e[0]["Detail"]["To"] === "off" && $e[0]["Detail"]["Note"] === "config.php says every file a scan finds is reported & left where it is." && is_int($e[0]["Detail"]["LastCheckedAt"]) && $e[0]["Detail"]["LastCheckedAt"] > 0 && strpos($e[0]["Summary"], "Quarantine stopped watching. It was ready at the last check, on ") === 0'
yes "it is a warning in the log, once" "[ \"\$(logcount 'A part stopped watching. Quarantine was ready')\" = \"$((LOST+1))\" ]"
MARK=$(evcount)
run --app-coverage-scheduled; is "the check after that" 0; lacks "it says so no second time" "Quarantine stopped watching"; has "it says nothing changed" "  $NOCHANGE "
yes "& keeps no second event of it" "[ \$(evcount) = $MARK ] && [ \"\$(logcount 'A part stopped watching. Quarantine was ready')\" = \"$((LOST+1))\" ]"
sed -i "s|^\$InfectedFileAction = .*;|$WASACTION|" $CONF
NOWACTION=$(grep '^\$InfectedFileAction = ' $CONF)
yes "what is done with an infected file is what it was" '[ -n "$WASACTION" ] && [ "$NOWACTION" = "$WASACTION" ]'
MARK=$(evcount)
run --app-coverage-scheduled; is "a check after it was switched on again" 0; has "it says the quarantine is watching" "  Quarantine is watching. It was off at the last check, on "
ev "it is one event, coverage.gained, of severity info" $MARK 'count($e) === 1 && $e[0]["Kind"] === "coverage.gained" && $e[0]["Severity"] === "info" && $e[0]["Category"] === 1 && $e[0]["Subject"] === array("Part" => "Quarantine") && $e[0]["Detail"]["From"] === "off" && $e[0]["Detail"]["To"] === "ready"'

# A part that is no longer installed stopped watching without anybody choosing it. The pipelineConfig.php of the Quarantine pipeline is moved out & back.
mv $A/Resources/Pipelines/Quarantine/pipelineConfig.php /tmp/pipelineConfig.php.check
MARK=$(evcount); FOUND=$(logcount "$CHECKED found coverage not whole")
run --app-coverage-scheduled; is "a check with the quarantine not installed" 1
has "it says the quarantine stopped watching & is detached" ", & is detached. Resources/Pipelines/Quarantine/pipelineConfig.php is not installed."; has "it says coverage is not whole, & names the part" "Coverage is not whole. Quarantine is detached."
ev "it is one event, coverage.lost, of high severity" $MARK 'count($e) === 1 && $e[0]["Kind"] === "coverage.lost" && $e[0]["Severity"] === "high" && $e[0]["Category"] === 1 && $e[0]["Detail"]["To"] === "detached" && $e[0]["Detail"]["Note"] === "Resources/Pipelines/Quarantine/pipelineConfig.php is not installed."'
yes "coverage that is not whole is a warning of the check's own" "[ \"\$(logcount \"$CHECKED found coverage not whole. Quarantine is detached.\")\" -ge 1 ] && [ \"\$(logcount \"$CHECKED found coverage not whole\")\" = \"$((FOUND+1))\" ]"
run --app-events 1 high; is "--app-events, high & above, after it" 0; has "the record lists a part that stopped watching without anybody choosing it as high" "high      coverage.lost         Quarantine stopped watching. It was ready at the last check, on "
MARK=$(evcount)
run --app-coverage-scheduled; is "the check after that still exits 1" 1; lacks "it says the part stopped no second time" "Quarantine stopped watching"; has "it still says coverage is not whole" "Coverage is not whole. Quarantine is detached."
yes "coverage that is not whole is a warning each time, & no event" "[ \$(evcount) = $MARK ] && [ \"\$(logcount \"$CHECKED found coverage not whole\")\" = \"$((FOUND+2))\" ]"
mv /tmp/pipelineConfig.php.check $A/Resources/Pipelines/Quarantine/pipelineConfig.php
MARK=$(evcount)
run --app-coverage-scheduled; is "a check with it installed again" 0; has "it says the quarantine is watching" "  Quarantine is watching. It was detached at the last check, on "
ev "its return is one event, coverage.gained" $MARK 'count($e) === 1 && $e[0]["Kind"] === "coverage.gained" && $e[0]["Detail"]["From"] === "detached"'

# The Event Core cannot keep the event of its own stopping. The log holds it, & the event of its return says what state it had been in.
mv $A/Resources/Engine/Cores/eventCore.php /tmp/eventCore.php.check
MARK=$(evcount); LOST=$(logcount 'A part stopped watching. Event Core was ready')
run --app-coverage-scheduled; is "a check with the Event Core not installed" 1
has "it says the Event Core stopped watching" "  Event Core stopped watching. It was ready at the last check, on "; has "it says coverage is not whole" "Coverage is not whole. Event Core is detached."
yes "no event of it could be kept, & the log holds the warning" "[ \$(evcount) = $MARK ] && [ \"\$(logcount 'A part stopped watching. Event Core was ready')\" = \"$((LOST+1))\" ]"
mv /tmp/eventCore.php.check $A/Resources/Engine/Cores/eventCore.php
MARK=$(evcount)
run --app-coverage-scheduled; is "a check with the Event Core installed again" 0; has "it says the Event Core is watching" "  Event Core is watching. It was detached at the last check, on "
ev "the event of its return says what state it had been in, & is of the category the Event Core works for" $MARK 'count($e) === 1 && $e[0]["Kind"] === "coverage.gained" && $e[0]["Category"] === 4 && $e[0]["Subject"] === array("Part" => "Event Core") && $e[0]["Detail"]["From"] === "detached" && $e[0]["Detail"]["To"] === "ready"'

# What a check wrote down is not what a check writes. The check that meets it is a first check again, & says why.
echo 'not a record' > $STATE
MARK=$(evcount)
run --app-coverage-scheduled; is "a check that does not believe what was written down" 0
has "it says so, as a check with no earlier one" "  $FIRSTCHECK What the last check wrote down is not what a check writes, so none of it was believed."
ev "it is a coverage.baseline that says why" $MARK 'count($e) === 1 && $e[0]["Kind"] === "coverage.baseline" && $e[0]["Detail"]["Notice"] === "What the last check wrote down is not what a check writes, so none of it was believed."'
yes "it wrote a record over it that is one, in a file that is still root's & 0600" "php -r '\$r = json_decode(file_get_contents(\$argv[1]), TRUE); exit((is_array(\$r) && \$r[\"Record\"] === 1 && count(\$r[\"Parts\"]) === 6) ? 0 : 1);' $STATE && [ \"\$(stat -c '%U %a' $STATE)\" = 'root 600' ] && [ \"\$(leftinscans)\" = \"coverage.state $LEFT\" ]"

# As a unit is started: with the few variables systemd gives a service that runs as root & no others, from the filesystem root, with nothing to read from.
# It is the command line the service holds, & it is not systemd that starts it here.
OUT=$(cd / && env -i PATH=/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin HOME=/root LOGNAME=root USER=root SHELL=/bin/sh "$(command -v php)" $P --app-coverage-scheduled 2>&1 </dev/null); ST=$?
is "a check with the environment of a unit" 0; has "a check with the environment of a unit" "  $NOCHANGE "; has "a check with the environment of a unit" "$WHOLE"

# A check takes no lock. It runs while a scan holds one, & says nothing of it.
( flock -x 9; sleep 4 ) 9>>$DATA/Scans/scan.lock &
sleep 1
run --app-coverage-scheduled; is "a check while the lock of a scan is held" 0; has "a check while the lock of a scan is held" "  $NOCHANGE "; lacks "a check while the lock of a scan is held" "Another scan is running"
wait

# --setup --install-service names both schedules. systemd is not running in here, so neither is written, & that is no failure.
OUT=$(php $P --setup --install-service 2>&1 </dev/null); ST=$?
is "--setup --install-service with two schedules" 0
has "it says the check runs on no schedule here" "Nothing here runs  protectCore.php --app-coverage-scheduled  on a schedule."; has "& neither does the scan" "Nothing here runs  protectCore.php --app-scan-scheduled  on a schedule."; lacks "nothing failed" "FAILED"
yes "no unit of HRProtect's was written to this machine" "! ls /etc/systemd/system/hrprotect-* >/dev/null 2>&1"
setconf ScheduledCoverageCalendar "'every;hour'"
OUT=$(php $P --setup --install-service 2>&1 </dev/null); ST=$?; is "--setup --install-service with a calendar of the check nobody can read" 0
has "it says the calendar of the check fell back, & to what" "The calendar of the timer coverage, every;hour, is not one systemd reads, so the timer runs daily."; lacks "it says nothing of the calendar of the scan" "The calendar of the timer scan"
setconf ScheduledCoverageCalendar "'hourly'"
yes "the calendar of the check is hourly again" "grep -q \"^\\\$ScheduledCoverageCalendar = 'hourly';\" $CONF"

# A config.php of v0.0.7 gains the setting by --config --repair, & is refused until then. A copy of the one in use is kept in /tmp.
# The one in use was repaired in section 24b, & a repair adds a setting beneath a comment of its own & not the block HRProtect ships.
# So the block is taken out where it is there, & the line of the setting where it is not. The upgrade test of v0.0.9 used the config.php v0.0.7 shipped, where it was handed that release.
cp -a $CONF /tmp/config.php.v008
sed -i '/--Scheduled Coverage Calendar--/,/^\$ScheduledCoverageCalendar = .*;$/d' $CONF; sed -i '/^\$ScheduledCoverageCalendar = /d' $CONF; sed -i "s/^\$ConfigVersion = 'v[0-9.]*';/\$ConfigVersion = 'v0.0.7';/" $CONF
yes "the config.php now lacks the setting, as one of v0.0.7 does, & says it is of v0.0.7" "! grep -q 'ScheduledCoverageCalendar' $CONF && grep -q \"^\\\$ScheduledScanCalendar = \" $CONF && grep -q \"^\\\$ConfigVersion = 'v0.0.7';\" $CONF"
STATEBEFORE=$(cat $STATE); MARK=$(evcount)
run --app-coverage-scheduled; is "a check with a config.php of v0.0.7" 1; has "a check with a config.php of v0.0.7" "HRProtect-28000"; has "it names the setting that is missing" "ScheduledCoverageCalendar"; lacks "a check with a config.php of v0.0.7" "What is watching"
yes "a check that was refused wrote nothing down & kept no event" "[ \"\$(cat $STATE)\" = '$STATEBEFORE' ] && [ \$(evcount) = $MARK ]"
OUT=$(echo YES | php $P --config --repair 2>&1); ST=$?; is "--config --repair of a config.php of v0.0.7" 0; has "--config --repair of a config.php of v0.0.7" "This will ADD 1 setting(s)"; has "it shows the setting it adds" "\$ScheduledCoverageCalendar = 'hourly'"; has "it says the stamp moves, & to what" "The version stamp moves from v0.0.7 to v$(required RequiredConfigVersion)."
yes "the setting is there as shipped, & the version is the one this core requires" "grep -q \"^\\\$ScheduledCoverageCalendar = 'hourly';\" $CONF && grep -q \"^\\\$ConfigVersion = 'v$(required RequiredConfigVersion)';\" $CONF"
yes "every line that sets a value is as it was before the setting was taken out, & in the order it was" "[ -n \"\$(grep '^[$]' $CONF)\" ] && [ \"\$(grep '^[$]' $CONF)\" = \"\$(grep '^[$]' /tmp/config.php.v008)\" ]"
run --app-coverage-scheduled; is "a check after the repair" 0; has "a check after the repair" "  $NOCHANGE "

# A release installed over this one leaves what a check wrote down where it is, because that is in the data location.
# So the check after an upgrade compares with the check before it, & an upgrade is no first check.
STATEBEFORE=$(cat $STATE)
OUT=$(cd "$TREE" && php protectCore.php -fp 2>&1 </dev/null); ST=$?; is "-fp from the tree, over the installation, after checks have run" 0
yes "what the last check wrote down is as it was" "[ \"\$(cat $STATE)\" = '$STATEBEFORE' ] && [ \"\$(stat -c '%U %a' $STATE)\" = 'root 600' ]"
MARK=$(evcount)
run --app-coverage-scheduled; is "the first check after it" 0; lacks "it is no first check" "$FIRSTCHECK"; has "it compares with the check before the release was installed" "  $NOCHANGE "
yes "& keeps no event" "[ \$(evcount) = $MARK ]"
# The config.php now in use is the one the tree carries. A repair finds every setting in it, & writes nothing.
yes "the config.php in use is the one the tree carries, to the byte" "cmp -s $CONF $TREE/Resources/config.php"
OUT=$(echo YES | php $P --config --repair 2>&1); ST=$?; is "--config --repair of the config.php the tree carries" 0; has "it finds every setting present, the one of v0.0.8 with them" "Every setting is present. Nothing was written."
yes "& it is still that config.php, to the byte" "cmp -s $CONF $TREE/Resources/config.php"
run --app-coverage; is "coverage is whole at the end of this section" 0

# 24d. A check confined as its unit is. Every check in this section was added for v0.0.8.
# systemd is not here to confine anything, so three of the four things a confined unit is given are done by hand, in a mount namespace that is
# the command's own: /home, /root & /run/user are empty, as ProtectHome leaves them, /tmp & /var/tmp are its own, as PrivateTmp leaves them,
# & it can gain no privilege, as NoNewPrivileges leaves it. Bubblewrap has already taken that from everything run in here, so every command
# of this script is run that way, & the helper asks for it all the same. RestrictSUIDSGID is not done. It refuses a file the bit that has it
# run as its owner or its group, & nothing HRProtect writes is given one.
# It is not systemd that does any of this. What it shows is that the check needs nothing a confined unit is denied, where the installation
# & the data location are outside /home & /root, as they are in here. Nothing is mounted outside the namespace, & nothing is unmounted by hand.
mkdir -p $W
cat > $W/confined.sh <<'CONFINED'
#!/bin/sh
# Hides what ProtectHome hides, gives what follows a /tmp & a /var/tmp of its own, lets it gain no privilege, & becomes it.
for hidden in /home /root /run/user /tmp /var/tmp; do
  if [ -d "$hidden" ]; then mount -t tmpfs -o mode=0700 tmpfs "$hidden" || exit 97; fi
done
cd / || exit 97
exec setpriv --no-new-privs env -i PATH=/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin HOME=/root LOGNAME=root USER=root SHELL=/bin/sh "$@"
CONFINED
confined() { OUT=$(unshare --mount --propagation private sh $W/confined.sh "$@" 2>&1 </dev/null); ST=$?; }
if ! command -v unshare >/dev/null 2>&1 || ! command -v setpriv >/dev/null 2>&1; then
  echo "  SKIPPED  the check confined as its unit is, because unshare or setpriv is not installed here."
else
  # The confinement itself, seen from inside it & from outside it.
  echo "seen from outside" > /tmp/e2e-outside.txt
  confined sh -c 'for hidden in /home /root /tmp /var/tmp; do [ -z "$(ls -A $hidden)" ] || echo "$hidden is not empty"; done; [ -e /tmp/e2e-outside.txt ] && echo "the /tmp outside is seen"; grep NoNewPrivs /proc/self/status; echo "HOME is $HOME"; echo "uid $(id -u)"'
  is "a command confined by hand" 0; has "it can gain no privilege" "$(printf 'NoNewPrivs:\t1')"; lacks "it sees nothing in /home, /root, /tmp or /var/tmp" "is not empty"; lacks "it does not see the /tmp outside" "the /tmp outside is seen"; has "it is root" "uid 0"; has "& its HOME is /root, which is empty" "HOME is /root"
  yes "outside it nothing was hidden: /tmp holds what it held" "[ -e /tmp/e2e-outside.txt ] && [ -e /tmp/shown.php ]"
  OUT=$(sh -c '[ -z "$(ls -A /tmp)" ] || echo "/tmp is not empty"; [ -e /tmp/e2e-outside.txt ] && echo "the /tmp outside is seen"' 2>&1)
  has "the same two looks made outside it see the /tmp of this script, so each can fail" "the /tmp outside is seen"; has "& that it is not empty" "/tmp is not empty"

  # The check, confined. It reads the installation, asks nothing of /home, & writes its two small files in the data location.
  run --app-coverage-scheduled; is "a check that is not confined, to compare with" 0
  PLAIN=$(echo "$OUT" | grep -E '^    (ScanCore|ClamAV|Quarantine|Event Core|Scheduled scan) ')
  MARK=$(evcount); WARNED=$(warned); WROTE=$(stat -c %i $STATE)
  confined "$(command -v php)" $P --app-coverage-scheduled
  is "a check confined as its unit is" 0; has "it finds nothing changed" "  $NOCHANGE "; has "& coverage whole" "$WHOLE"; lacks "PHP raised nothing" "Warning: "; lacks "nor did the Engine" "ERROR!!!"
  NOW=$(echo "$OUT" | grep -E '^    (ScanCore|ClamAV|Quarantine|Event Core|Scheduled scan) ')
  yes "every part stands for it as it stands for a check that is not confined" '[ -n "$PLAIN" ] && [ "$NOW" = "$PLAIN" ] && [ "$(echo "$PLAIN" | wc -l)" = "5" ]'
  yes "it wrote down what it saw, in the data location, kept no event & warned of nothing" "[ \"\$(stat -c %i $STATE)\" != \"$WROTE\" ] && [ \"\$(stat -c '%U %a' $STATE)\" = 'root 600' ] && [ \$(evcount) = $MARK ] && [ \"\$(warned)\" = \"$WARNED\" ]"

  # A part that stops watching is seen from inside the confinement, & its event is kept there.
  WASACTION=$(grep '^\$InfectedFileAction = ' $CONF)
  setconf InfectedFileAction "'report'"
  MARK=$(evcount)
  confined "$(command -v php)" $P --app-coverage-scheduled
  is "a confined check after the quarantine was switched off" 0; has "it says the quarantine stopped watching" "  Quarantine stopped watching. It was ready at the last check, on "
  ev "& keeps the event of it, which is in the data location as well" $MARK 'count($e) === 1 && $e[0]["Kind"] === "coverage.lost" && $e[0]["Subject"] === array("Part" => "Quarantine") && $e[0]["Severity"] === "medium"'
  sed -i "s|^\$InfectedFileAction = .*;|$WASACTION|" $CONF
  NOWACTION=$(grep '^\$InfectedFileAction = ' $CONF)
  yes "what is done with an infected file is what it was" '[ -n "$WASACTION" ] && [ "$NOWACTION" = "$WASACTION" ]'
  MARK=$(evcount)
  confined "$(command -v php)" $P --app-coverage-scheduled
  is "a confined check after it was switched on again" 0; has "it says the quarantine is watching" "  Quarantine is watching. It was off at the last check, on "
  ev "& keeps that event" $MARK 'count($e) === 1 && $e[0]["Kind"] === "coverage.gained"'

  # A unit that cannot see its installation fails, which is what Documentation/ABOUT_COVERAGE.txt says of a data location beneath /home.
  # The copy a unit runs is in the data location. Here the whole of /DATA is hidden from the command as ProtectHome would hide /home,
  # in a namespace of its own, & nothing outside it is touched. PHP leaves with 1 for a file it cannot open, which no unit calls a success.
  OUT=$(unshare --mount --propagation private sh -c 'mount -t tmpfs -o mode=0700 tmpfs /DATA || exit 97; exec "$@"' hidden "$(command -v php)" $P --app-coverage-scheduled 2>&1 </dev/null); ST=$?
  is "a check whose installation is hidden from it" 1; has "PHP says it could not open the file" "Could not open input file"; lacks "it looked at no part" "What is watching"
  yes "& the installation is still there outside it" "[ -f $P ] && [ -f $STATE ]"
  run --app-coverage; is "coverage is whole at the end of this section" 0
fi

# 24e. Two checks at one moment. Every check in this section was added for v0.0.8.
# A check holds no lock, so two that run together each compare with the same record, & each may keep the event of one change.
# Documentation/ABOUT_COVERAGE.txt says a change is in the event record once at least. Here it is once or twice, & the record is whole afterwards.
WASACTION=$(grep '^\$InfectedFileAction = ' $CONF)
setconf InfectedFileAction "'report'"
MARK=$(evcount)
php $P --app-coverage-scheduled >/tmp/check.first 2>&1 </dev/null & FIRSTPID=$!
php $P --app-coverage-scheduled >/tmp/check.second 2>&1 </dev/null & SECONDPID=$!
wait $FIRSTPID; FIRSTST=$?; wait $SECONDPID; SECONDST=$?
BOTHKEPT=$(( $(evcount) - MARK ))
yes "two checks at one moment each leave with 0, & neither raises anything" "[ $FIRSTST = 0 ] && [ $SECONDST = 0 ] && ! grep -q 'Warning: \|ERROR!!!' /tmp/check.first /tmp/check.second"
yes "the change is in the event record once at least, & twice at most" "[ $BOTHKEPT -ge 1 ] && [ $BOTHKEPT -le 2 ]"
ev "each event that was kept is the event of that change" $MARK 'count($e) >= 1 && count(array_filter($e, function ($kept) { return $kept["Kind"] === "coverage.lost" && $kept["Subject"] === array("Part" => "Quarantine") && $kept["Detail"]["To"] === "off"; })) === count($e)'
yes "what was written down is a whole record, which holds the quarantine as off" "php -r '\$r = json_decode(file_get_contents(\$argv[1]), TRUE); exit((is_array(\$r) && \$r[\"Record\"] === 1 && count(\$r[\"Parts\"]) === 6 && \$r[\"Parts\"][2] === array(\"Part\" => \"Quarantine\", \"State\" => \"off\")) ? 0 : 1);' $STATE && [ \"\$(stat -c '%U %a' $STATE)\" = 'root 600' ] && [ \"\$(leftinscans)\" = \"coverage.state $LEFT\" ]"
echo "     two checks at one moment kept $BOTHKEPT event(s) of one change."
MARK=$(evcount)
run --app-coverage-scheduled; is "the check after the two" 0; has "it finds nothing changed, so the change is said no third time" "  $NOCHANGE "
yes "& keeps no event" "[ \$(evcount) = $MARK ]"
sed -i "s|^\$InfectedFileAction = .*;|$WASACTION|" $CONF
NOWACTION=$(grep '^\$InfectedFileAction = ' $CONF)
yes "what is done with an infected file is what it was" '[ -n "$WASACTION" ] && [ "$NOWACTION" = "$WASACTION" ]'
run --app-coverage-scheduled; is "a check after it was switched on again" 0; has "it says the quarantine is watching" "  Quarantine is watching. It was off at the last check, on "
# What a check wrote down is root's to read. -v is any account's to run, so another account is told where the timer stands & no more.
run -v; has "-v for root says when a check last looked" "$(vrow 'Scheduled check' "SWITCHED OFF. $NOSYSTEMDCHECK It last looked ")"
OUT=$(runuser -u www-data -- php $P -v 2>&1); ST=$?
has "-v for another account has the row of the check" "$(vrow 'Scheduled check' "SWITCHED OFF. $NOSYSTEMDCHECK")"; lacks "it does not say when a check last looked, which only root can read" "It last looked"; lacks "PHP raises nothing over a file it may not read" "Warning: "
yes "another account cannot read what a check wrote down" "! runuser -u www-data -- cat $STATE"
run --app-coverage; is "coverage is whole at the end of this section" 0

# 24f. Dependency approvals, which are the Engine's from its v5.1.0. Every check in this section was added for v0.0.9.
# Each pipeline carries a record of who approved each dependency it runs, & until when. HRProtect ships with --Require Current Dependency Approvals-- FALSE,
# so nothing is refused for an approval, & a pipeline that runs on one that has lapsed says so in the log. Where an administrator sets it TRUE the Engine runs
# no pipeline whose record lacks a current approval, & HRProtect says so wherever it says where a scanner stands. Until v0.0.9 it called such a scanner ready.
# The day each approval expires on is changed in the installed records, so nothing here waits for a day, & each record is put back as it was.
REC=$A/Resources/Pipelines/ScanCore/DEPENDENCY_APPROVALS.txt; CLAMREC=$A/Resources/Pipelines/ClamAV/DEPENDENCY_APPROVALS.txt
cp -a $REC /tmp/approvals.scancore.kept; cp -a $CLAMREC /tmp/approvals.clamav.kept
expire() { sed -i -E "s|^(    Expires on +)[0-9]{2}/[0-9]{2}/[0-9]{4}\$|\\1$2|" $1; }
DUE='Its DEPENDENCY_APPROVALS.txt is due a fresh audit.'
NOTOFFERED='because --Require Current Dependency Approvals-- is TRUE in config.php & Resources/Pipelines/ScanCore/DEPENDENCY_APPROVALS.txt holds no current approval of '
yes "the record of the ScanCore pipeline is the one the tree carries, & holds an approval that expires on a day" "cmp -s $REC $TREE/Resources/Pipelines/ScanCore/DEPENDENCY_APPROVALS.txt && grep -Eq '^    Expires on +[0-9]{2}/[0-9]{2}/[0-9]{4}\$' $REC"
yes "config.php ships with no approval required" "grep -qxF '\$RequireCurrentDependencyApprovals = FALSE;' $CONF"
expire $REC 01/01/2099; expire $CLAMREC 01/01/2099
LAPSED=$(logcount "$DUE")
run --app-scan $W/clean; is "a scan with every approval that was given still current" 0
yes "nothing is said of an approval that is current" "[ \"\$(logcount \"$DUE\")\" = $LAPSED ]"
# ABOUT_COVERAGE.txt shows the row of a scanner that is not offered, as the records are shipped & while each approval they hold is current. It is held to that here.
setconf RequireCurrentDependencyApprovals TRUE
run --app-coverage; is "with an approval required & every approval that was given current, coverage is not whole" 1
yes "ABOUT_COVERAGE.txt shows one row of a scanner that is not offered" "[ \"\$(grep -cF '      ScanCore        scanner   unable    ' $TREE/Documentation/ABOUT_COVERAGE.txt)\" = 1 ]"
has "that row is what --app-coverage prints, to the letter" "$(grep -F '      ScanCore        scanner   unable    ' $TREE/Documentation/ABOUT_COVERAGE.txt | cut -c3-)"
has "it names the four dependencies nobody has audited, & no other" "holds no current approval of Curl, Git, PHP & PHP Zlib. Run  --setup --check-depends ."
setconf RequireCurrentDependencyApprovals FALSE
expire $REC 01/01/2020
run --app-scan $W/clean; is "a scan with a scanner whose approvals have lapsed, where none is required" 0; has "it reads every file as it did" "Not read in full            0"; lacks "it reads every file as it did" "is not offered"
yes "the log says once that the pipeline runs on what has lapsed" "[ \"\$(logcount \"$DUE\")\" = $((LAPSED+1)) ] && [ \"\$(logcount 'The ScanCore pipeline runs on lapsed approval')\" -ge 1 ]"
run --app-coverage; is "coverage is whole with an approval that has lapsed & is not required" 0; has "the scanner is ready" "$(row ScanCore scanner ready $SCV 'It is the default scanner.')"
run -v; has "-v lists what has lapsed, by the pipeline" "ScanCore                    LAPSED, "; lacks "& counts it as no check that failed" "check(s) failed"
# Required. The record of the ScanCore pipeline holds dependencies nobody has audited yet, so the setting alone keeps the scanner back, whatever the day.
# The approvals of ClamAV are made to lapse as well, so that no scanner is offered here whether or not ClamAV is installed.
expire $CLAMREC 01/01/2020
setconf RequireCurrentDependencyApprovals TRUE
MARK=$(evcount); LEFTOUT=$(logcount 'The scancore scanner is not offered on this server, because')
run --app-scan $W/clean; is "a scan with the default scanner not offered" 2
has "it says the scanner is not offered, & why" "The scancore scanner is not offered on this server, $NOTOFFERED"; has "& what to run" "Run  --setup --check-depends  to see what it needs."
lacks "it does not call the scanner not installed" "is not installed"; lacks "it scans nothing" "Scanning"
run --app-scan $W/clean all; is "nor does a scan with every scanner, where none is offered" 2; has "it says no scanner can be run" "No scanner can be run on this server."
yes "the log says why every scanner runs without it" "[ \"\$(logcount 'The scancore scanner is not offered on this server, because')\" = $((LEFTOUT+1)) ] && [ \"\$(logcount ', so a scan with every scanner runs without it.')\" -ge 2 ]"
yes "a scan refused its scanner keeps no event, as one whose scanner is not installed keeps none" "[ \$(evcount) = $MARK ]"
run --app-coverage; is "coverage is not whole with the default scanner not offered" 1
has "the scanner is unable, & its row says why" "$(row ScanCore scanner unable $SCV "It is not offered, $NOTOFFERED")"; has "it is named as not watching" "Coverage is not whole. ScanCore is unable."
if [ $HAVECLAM = 1 ]; then has "a scanner that is off & is not offered is still off, & its row says why no scan could run it" "$(row ClamAV scanner off $CLV "$NOTDEFAULT It is not offered, because --Require Current Dependency Approvals-- is TRUE in config.php & Resources/Pipelines/ClamAV/DEPENDENCY_APPROVALS.txt holds no current approval of ")"; fi
run --app-coverage --probe; is "nor with --probe" 1; has "the scanner is unable there too, & is handed no file to judge" "$(row ScanCore scanner unable $SCV "It is not offered, $NOTOFFERED")"
run -v; has "-v says the default scanner is not offered, as a row that failed" "$(vrow 'Default scanner' "FAILED, NOT OFFERED, scancore, $NOTOFFERED")"
has "& what to run" "Run --setup --check-depends, or change --Default Virus Scanner--"; has "the Engine says the same of the pipeline" "ScanCore                    NOT OFFERED, "
MARK=$(evcount)
run --app-coverage-scheduled; is "a check on a schedule with the default scanner not offered" 1; has "it says the scanner stopped watching" "ScanCore stopped watching. It was ready at the last check, on "
ev "it keeps one event, coverage.lost, of high severity, which says the scanner is unable & why" $MARK 'count($e) === 1 && $e[0]["Kind"] === "coverage.lost" && $e[0]["Severity"] === "high" && $e[0]["Category"] === 1 && $e[0]["Subject"] === array("Part" => "ScanCore") && $e[0]["Detail"]["From"] === "ready" && $e[0]["Detail"]["To"] === "unable" && strpos($e[0]["Detail"]["Note"], "It is not offered, because --Require Current Dependency Approvals-- is TRUE in config.php & Resources/Pipelines/ScanCore/DEPENDENCY_APPROVALS.txt holds no current approval of ") === 0'
# Not required again, & the records as the tree carries them.
setconf RequireCurrentDependencyApprovals FALSE
cp -a /tmp/approvals.scancore.kept $REC; cp -a /tmp/approvals.clamav.kept $CLAMREC
yes "each record is the one the tree carries again, & root's" "cmp -s $REC $TREE/Resources/Pipelines/ScanCore/DEPENDENCY_APPROVALS.txt && cmp -s $CLAMREC $TREE/Resources/Pipelines/ClamAV/DEPENDENCY_APPROVALS.txt && [ \"\$(stat -c %U $REC)\" = root ]"
MARK=$(evcount)
run --app-coverage-scheduled; is "a check on a schedule once no approval is required" 0; has "it says the scanner is watching" "  ScanCore is watching. It was unable at the last check, on "
ev "its return is one event, coverage.gained" $MARK 'count($e) === 1 && $e[0]["Kind"] === "coverage.gained" && $e[0]["Subject"] === array("Part" => "ScanCore") && $e[0]["Detail"]["From"] === "unable"'
run --app-scan $W/clean; is "& a scan runs again" 0
run --app-coverage; is "coverage is whole at the end of this section" 0

# 25. The sandbox a scan runs its scanner in, as root builds it. Every check here was added for v1.0.0.
# A file of this script's own stands where each scanner is, & HRProtect runs a scan with it. It scans nothing. It tries to open each path it is given, to
# write to it, & writes nothing. It answers as the scanner would: a threat where a path opened, & nothing where each was refused, which is a clean file.
# A path it cannot read at all is answered as a file that was not read in full, so a path that is not there is never a pass.
# /dev/null is a path any tool may write. With it the scan must name a threat, which shows that the file is what ran & that its answer is heard.
# With three settings of the kernel's the scan must call what it was handed clean.
# Writes the file that stands in for a scanner. It is told the file, the paths to try, whose answers to give & what that scanner says its version is.
standin() {
  cat > "$1" <<STANDIN
#!$(command -v php)
<?php
// Documentation/Build/Tests/hrprotect-e2e.sh of HRProtect writes this where a scanner is, for one part, & runs a scan with it. It scans nothing.
// It tries to open each path below to write to it, & writes nothing. Where one opens it answers as $3 does of a threat. Where one cannot be read at all
// it answers as $3 does of a file it could not finish. Where each is refused it answers as $3 does of a clean file.
\$tried = array($2);
\$handed = ('$3' === 'ClamAV') ? (string)end(\$argv) : (isset(\$argv[1]) ? (string)\$argv[1] : '');
\$opened = \$unread = FALSE;
if (in_array('--version', \$argv, TRUE)) { echo '$4'."\n"; exit(0); }
foreach (\$tried as \$path) {
  if (@file_get_contents(\$path) === FALSE) \$unread = TRUE;
  \$handle = @fopen(\$path, 'r+');
  if (\$handle !== FALSE) { \$opened = TRUE; fclose(\$handle); } }
if ('$3' === 'ClamAV') { if (\$opened) echo \$handed.": Standin.Opened FOUND\n"; exit(\$opened ? 1 : (\$unread ? 2 : 0)); }
// ScanCore's pipeline hands a line on where something follows the path, as ScanCore's own lines have it.
if (\$opened) echo 'Infected: '.\$handed." (Standin.Opened)\n";
else if (\$unread) echo 'Incomplete: '.\$handed." (Standin.Unread)\n";
STANDIN
}
SETTINGS="'/proc/sys/vm/overcommit_memory', '/proc/sys/kernel/panic', '/proc/sys/fs/file-max'"
KEPTSETTINGS=$(cat /proc/sys/vm/overcommit_memory /proc/sys/kernel/panic /proc/sys/fs/file-max 2>&1 | tr '\n' ' ')
mkdir -p $W/sandbox $W/standin; echo ordinary > $W/sandbox/handed.txt
setconf InfectedFileAction "'report'"
mv $SC/ScanCore.php $SC/ScanCore.kept.php
standin $SC/ScanCore.php "'/dev/null'" ScanCore ''
chmod --reference=$SC/ScanCore.kept.php $SC/ScanCore.php
run --app-scan $W/sandbox/handed.txt scancore; is "a scan whose scanner can open a file to write to it" 1; has "the file that stands in for ScanCore is what ran, & its answer is heard" "scancore: Infected: handed.txt (Standin.Opened)"
standin $SC/ScanCore.php "$SETTINGS" ScanCore ''
run --app-scan $W/sandbox/handed.txt scancore; is "a scan whose scanner tries three settings of the kernel's, in the sandbox root built for ScanCore" 0; has "each is refused to it, so what it was handed is clean" "Clean                       1"
mv $SC/ScanCore.php /tmp/ScanCore.standin.sandbox.php; mv $SC/ScanCore.kept.php $SC/ScanCore.php
yes "ScanCore is back as the tree carries it, & nothing else is where it stood" "cmp -s $SC/ScanCore.php $TREE/Resources/Pipelines/ScanCore/ScanCore/ScanCore.php && [ ! -e $SC/ScanCore.kept.php ]"
if [ $HAVECLAM = 1 ] && ! command -v unshare >/dev/null 2>&1; then
  echo "  SKIPPED  the sandbox root builds for ClamAV, because unshare is not installed here."
elif [ $HAVECLAM = 1 ]; then
  # The file stands where the Engine finds clamscan, in a mount namespace of the scan's own. Nothing outside it is mounted over, & nothing is unmounted by hand.
  # The Engine looks in these six folders, in this order, before it asks the shell.
  CLAMBIN=''; for folder in /usr/local/bin /usr/local/sbin /usr/bin /usr/sbin /bin /sbin; do [ -z "$CLAMBIN" ] && [ -f $folder/clamscan ] && [ -x $folder/clamscan ] && CLAMBIN=$folder/clamscan; done
  [ -z "$CLAMBIN" ] && CLAMBIN=$(command -v clamscan)
  CLAMSAYS=$(clamscan --version 2>/dev/null | head -n 1 | tr -d "'\\\\")
  asclam() { OUT=$(unshare --mount --propagation private sh -c 'mount --bind "$1" "$2" || exit 97; shift 2; exec "$@"' standin $W/standin/clamscan $CLAMBIN "$(command -v php)" $P "$@" 2>&1 </dev/null); ST=$?; }
  standin $W/standin/clamscan "'/dev/null'" ClamAV "$CLAMSAYS"; chmod 0755 $W/standin/clamscan
  asclam --app-scan $W/sandbox/handed.txt clamav; is "a scan whose scanner can open a file to write to it, with ClamAV" 1; has "the file that stands in for ClamAV is what ran, & its answer is heard" "clamav: Infected: handed.txt (Standin.Opened)"
  standin $W/standin/clamscan "$SETTINGS" ClamAV "$CLAMSAYS"
  asclam --app-scan $W/sandbox/handed.txt clamav; is "a scan whose scanner tries three settings of the kernel's, in the sandbox root built for ClamAV" 0; has "each is refused to it, so what it was handed is clean" "Clean                       1"
  yes "clamscan is what it was, outside the namespace of those scans" "[ -n '$CLAMBIN' ] && ! cmp -s $CLAMBIN $W/standin/clamscan && [ \"\$(clamscan --version 2>/dev/null | head -n 1 | tr -d \"'\\\\\\\\\")\" = '$CLAMSAYS' ]"
fi
setconf InfectedFileAction "'quarantine'"
yes "nothing was written: each of the three settings is what it was" "[ \"\$(cat /proc/sys/vm/overcommit_memory /proc/sys/kernel/panic /proc/sys/fs/file-max 2>&1 | tr '\\n' ' ')\" = '$KEPTSETTINGS' ]"
run --app-scan $W/sandbox/handed.txt; is "with each scanner back, the same file" 0; has "it is clean" "Clean                       1"
run --app-coverage; is "coverage is whole at the end of this section" 0

# 26. The log ScanCore wrote is read back as a plain file with one name, or not at all, & a file whose log was not read is never called clean.
# Every check here was added for v1.0.1. A file of this script's own stands where ScanCore.php is for this section. It is ScanCore, kept beside it
# under another name, but that for a file whose name asks for it, it leaves in place of its log a link to another file, a pipe, or a file with a second name.
mkdir -p $W/logback; for n in plain aslink aspipe astwin; do echo "an ordinary file, $n" > $W/logback/$n.txt; done
mv $SC/ScanCore.php $SC/ScanCore.kept.php
cat > $SC/ScanCore.php <<'STANDIN'
<?php
// Documentation/Build/Tests/hrprotect-e2e.sh of HRProtect writes this where ScanCore.php is, for one section, & puts ScanCore back. It is ScanCore, kept beside it as ScanCore.kept.php,
// but that once ScanCore has ended it leaves in place of its log what a log is not, for a file whose name asks for it: a link to the log, a pipe, or the log with a second name.
// Handed a folder, it does so where any file in it has such a name, so that a scan of many files is asked about each of them alone.
$handed = isset($argv[1]) ? (string)$argv[1] : '';
$names = array(basename($handed));
if (is_dir($handed)) foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($handed, FilesystemIterator::SKIP_DOTS)) as $entry) $names[] = $entry->getFilename();
$asked = '';
foreach ($names as $name) foreach (array('aslink', 'aspipe', 'astwin') as $word) if ($asked === '' && strpos($name, $word) !== FALSE) $asked = $word;
$log = '';
foreach ($argv as $position => $word) if ($word === '-lf' && isset($argv[$position + 1])) $log = (string)$argv[$position + 1];
register_shutdown_function(function () use ($asked, $log) {
  if ($log === '' || !is_file($log)) return;
  $beside = dirname($log).'/beside-'.bin2hex(random_bytes(4)).'.txt';
  if ($asked === 'aslink') { rename($log, $beside); symlink($beside, $log); }
  else if ($asked === 'aspipe') { unlink($log); posix_mkfifo($log, 0600); }
  else if ($asked === 'astwin') link($log, $beside); });
require __DIR__.'/ScanCore.kept.php';
STANDIN
chmod --reference=$SC/ScanCore.kept.php $SC/ScanCore.php
LEFT=$(ls $DATA/Scans | tr '\n' ' ')
run --app-scan $W/logback/plain.txt scancore; is "the file that stands in for ScanCore still judges a file whose log is a log" 0; has "it is clean" "Clean                       1"
for n in aslink aspipe astwin; do
  case $n in aslink) WHAT="a link to another file";; aspipe) WHAT="a pipe";; astwin) WHAT="a file with a second name";; esac
  MARK=$(evcount); SAID=$(logcount "The log ScanCore wrote for $n.txt could not be read back, so the file is not known to be clean.")
  run --app-scan $W/logback/$n.txt scancore; is "a scan whose scanner left $WHAT where its log was" 3
  has "the file is not read in full, & the scan says why" "(the log ScanCore wrote could not be read back)"; has "& it is counted as that" "Not read in full            1"
  lacks "it is not called clean" "Clean                       1"; lacks "nothing is called infected or quarantined" "quarantined as"
  yes "the log says once that it could not be read back, & names the file" "[ \"\$(logcount 'The log ScanCore wrote for $n.txt could not be read back, so the file is not known to be clean.')\" = $((SAID+1)) ]"
  ev "the scan ends with an event of medium severity that counts the file as not read in full" $MARK 'count($e) === 2 && $e[1]["Kind"] === "scan.finished" && $e[1]["Severity"] === "medium" && $e[1]["Detail"]["Status"] === 3 && $e[1]["Detail"]["Tally"]["Incomplete"] === 1 && $e[1]["Detail"]["Tally"]["Clean"] === 0'
  yes "the file is where it was, & as it was" "[ \"\$(cat $W/logback/$n.txt)\" = 'an ordinary file, $n' ]"
done
run --app-scan $W/logback scancore; is "the four together" 3; has "the one whose log is a log is clean" "Clean                       1"; has "& the three are not read in full" "Not read in full            3"
yes "no scanner is left running, & the scan folder holds what it held before" "! pgrep -f -- '/res/ScanCore' >/dev/null && [ -n '$LEFT' ] && [ \"\$(ls $DATA/Scans | tr '\\n' ' ')\" = '$LEFT' ]"
mv $SC/ScanCore.php /tmp/ScanCore.logback.php; mv $SC/ScanCore.kept.php $SC/ScanCore.php
yes "ScanCore is back as the tree carries it, & nothing else is where it stood" "cmp -s $SC/ScanCore.php $TREE/Resources/Pipelines/ScanCore/ScanCore/ScanCore.php && [ ! -e $SC/ScanCore.kept.php ]"
run --app-scan $W/logback scancore; is "with ScanCore back, the same four files" 0; has "every one is clean" "Clean                       4"
run --app-coverage; is "coverage is whole at the end of this section" 0

# 27. Nothing in the record was changed or removed by any of this, & every line of it is an event.
yes "every line of the record is one event of thirteen fields" "php -r '\$n = 0; foreach (glob(\$argv[1].\"/Events-*.jsonl\") as \$f) foreach (file(\$f, FILE_IGNORE_NEW_LINES) as \$l) { \$r = json_decode(\$l, TRUE); if (!is_array(\$r) || count(\$r) !== 13 || \$r[\"Record\"] !== 1) exit(1); \$n++; } exit(\$n > 40 ? 0 : 1);' $EV"
run --app-events 1; is "the whole record is read at the end" 0; lacks "the whole record is read at the end" "are not events"; lacks "the whole record is read at the end" "could not be read"
yes "no PHP warning, notice or error was printed or logged anywhere" "! grep -rqiE 'PHP (Warning|Notice|Deprecated|Fatal)|Stack trace' $DATA/Engine $DATA/Logs $W/foreground*.out 2>/dev/null"

echo "End to end: $PASS passed, $FAIL failed."
[ $FAIL = 0 ]
