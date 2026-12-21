#!/bin/bash
# HRProtect v1.0.0 on the HRProprietary Engine v5.1.5. The upgrade an administrator makes to v1.0.0 from v0.0.9, & the way back.
#
#   sudo bash /path/to/HRProtect/Documentation/Build/Tests/contained-install.sh bash Documentation/Build/Tests/hrprotect-upgrade.sh /path/to/v0.0.9 /path/to/HRProtect
#
# It runs only inside the contained-install.sh the tree of v1.0.0 carries, in Documentation/Build/Tests, against an installation it makes
# itself in memory, & refuses to start anywhere else. Each tree is a whole release, where this can read it & cannot write it.
# The first is v0.0.9, as the release was handed over or as the public repository holds it, which keeps two paths the release retired.
# v1.0.0 changes no command of HRProtect's. It takes the Engine's v5.1.5, whose half of config.php has one setting more, & it holds
# HRProtect's own tests, which v0.0.9 did not. So this holds four things: that what v0.0.9 kept is still read, that a config.php of
# v0.0.9 is refused, repaired & used, that the Engine an installation runs is the later one, & that the way back is open.
#
# 1. It installs v0.0.9 with -fp, changes two settings, runs the scan on a schedule once, checks coverage once & keeps what was kept.
#    It sees the old behaviour there: the Engine v5.1.0r, whose Environment Core fetches a branch named master for -u=edge.
# 2. It installs v1.0.0 over it with -fp from its tree, & sees what an administrator would: which config.php is in use, where the one
#    before it is kept, the Engine it runs, the address -u=edge fetches, & that what was quarantined, recorded, reported & written
#    down is still there & is read.
# 3. It makes the first check of coverage on a schedule after the upgrade, which compares with the check v0.0.9 made.
# 4. It puts the config.php of v0.0.9 back, sees v1.0.0 refuse it for the one setting it lacks, repairs it & uses it.
# 5. It has v1.0.0 put back what v0.0.9 quarantined, & a scan on the schedule find it again.
# 6. It runs -fp from the tree of v0.0.9, as somebody going back would. Nothing refuses it, because v1.0.0 holds no code beneath
#    Resources that v0.0.9 lacks. It sees v0.0.9 read what v1.0.0 left, & v1.0.0 kept as the installation before it.
# 7. It installs v1.0.0 once more, & sees its next check compare with the last one made.
# 8. It goes back once more & unpacks v1.0.0 over the installation, config.php left out, as a release is unpacked over an installation
#    by hand. It sees every command refused until --config --repair has run, & -fp take nothing away.
#
# It removes nothing itself. A file leaves quarantine through --app-restore, & a folder is moved to another name. The Engine's -fp removes
# the installation kept before the one it keeps, as it always does, & in its first section the two paths v0.0.9 retired, where the tree
# of v0.0.9 it was handed still holds them.
# systemd is not running in here. No unit is written by anything this runs, so what an enabled timer does through an upgrade is not seen.
# Nothing here reaches a network, so -u is not run. What it fetches is read from the installed Environment Core.
# It is written for these two releases, & stops where it is handed any other.
OLD=${1:-}; NEW=${2:-}
stop() { echo "STOPPED. $1 Nothing was run. See Documentation/Build/Tests/README_HRPROTECT.txt." >&2; exit 4; }
[ "${HRP_CONTAINED:-}" = "1" ] && [ "${HRP_INSTALL:-}" = "1" ] || stop "This script runs only inside the contained-install.sh the tree carries, in Documentation/Build/Tests."
[ "$(id -u)" = "0" ] || stop "It is not running as root."
[ -w / ] && stop "The filesystem root can be written here."
[ "$(stat -f -c %T /DATA 2>/dev/null)" = "tmpfs" ] || stop "/DATA is not memory made for this run."
[ "$(stat -f -c %T /tmp 2>/dev/null)" = "tmpfs" ] || stop "/tmp is not memory made for this run."
case "$OLD" in /*) ;; *) stop "Name the tree of v0.0.9 from the filesystem root.";; esac
case "$NEW" in /*) ;; *) stop "Name the tree of v1.0.0 from the filesystem root.";; esac
[ -f "$OLD/protectCore.php" ] && [ -f "$NEW/protectCore.php" ] || stop "Name the tree of v0.0.9 & then the tree of v1.0.0."
[ -w "$OLD/protectCore.php" ] && stop "$OLD can be written here."
[ -w "$NEW/protectCore.php" ] && stop "$NEW can be written here."
[ -e /DATA/HRProtect ] && stop "/DATA already holds an installation."
versionOf() { sed -n "s/^ *[$]HRProtectVersion = 'v\([0-9.]*\)';.*$/\1/p" "$1/protectCore.php" | head -1; }
OLDV=$(versionOf "$OLD"); NEWV=$(versionOf "$NEW")
[ "$OLDV" = "0.0.9" ] || stop "$OLD is not the tree of v0.0.9."
[ "$NEWV" = "1.0.0" ] || stop "$NEW is not the tree of v1.0.0."
DATA=/DATA/HRProtect; A=$DATA/Application; P=$A/protectCore.php; CONF=$A/Resources/config.php; KEPT=$DATA/Last-Installed-Version
W=/DATA/upgrade; ASIDE=/DATA/aside; ENVCORE=Resources/Engine/Cores/environmentCore.php
STATE=$DATA/Scans/coverage.state; RAN=$DATA/Scans/schedule.state
PASS=0; FAIL=0
ok()   { PASS=$((PASS+1)); }
bad()  { FAIL=$((FAIL+1)); echo "  FAIL  $1"; [ -n "${2:-}" ] && echo "$2" | head -14 | cut -c1-400 | sed 's/^/        /'; }
run()  { OUT=$(php $P "$@" 2>&1 </dev/null); ST=$?; }
install() { OUT=$(cd "$1" && php protectCore.php -fp 2>&1 </dev/null); ST=$?; }
is()   { [ "$ST" = "$2" ] && ok || bad "$1: status $ST, expected $2" "$OUT"; }
has()  { echo "$OUT" | grep -qF -- "$2" && ok || bad "$1: output lacks [$2]" "$OUT"; }
lacks(){ echo "$OUT" | grep -qF -- "$2" && bad "$1: output holds [$2]" "$OUT" || ok; }
yes()  { if eval "$2" >/dev/null 2>&1; then ok; else bad "$1"; fi; }
eicar() { php -r '$e = "X5O!P%@AP[4\\PZX54(P^)7CC)7}\$"."EICAR-STANDARD-ANTIVIRUS-TEST-FILE!\$H+H*"; file_put_contents($argv[1], $e);' "$1"; }
evcount() { cat $DATA/Events/Events-*.jsonl 2>/dev/null | wc -l; }
quarantined() { ls $DATA/Quarantine | grep quarantined | sed 's/.quarantined//'; }
row() { printf '    %-15s %-9s %-9s %-9s %s' "$1" "$2" "$3" "$4" "$5"; }
NOSYSTEMDCHECK="systemd is not running on this server, so nothing HRProtect writes looks at these parts on a schedule.  sudo php protectCore.php --app-coverage-scheduled  looks once."
FIRSTCHECK="This check has no earlier one to compare with, so it says nothing of what changed."
NOCHANGE="No part has stopped watching, & none has begun to, since the last check, on"
# The one setting v1.0.0 has that v0.0.9 lacks, & the stamp, which a repair moves.
ADDED='ConfigVersion|SignInUploadPassWindow'

echo "== 1. v$OLDV is installed, given two settings of its own & used."
install "$OLD"; is "-fp from the tree of v$OLDV" 0; has "it is installed" "into $A."
run -v; has "v$OLDV reports its version" "HRProtect $OLDV"; lacks "nothing fails its checks" "check(s) failed"
has "v$OLDV runs the Engine v5.1.0r" "  Engine     5.1.0r, requires 5.1.0r"; has "& its Environment Core v4.3.3r" "& its Environment Core 4.3.3r, requires 4.3.3r"
yes "the Environment Core of v$OLDV fetches a branch named master for -u=edge, which HRProtect's repository lacks" "grep -qF 'archive/refs/heads/master' $A/$ENVCORE && ! grep -qF 'archive/HEAD' $A/$ENVCORE"
yes "the installation holds neither path v$OLDV retired, whether the tree it came from holds them or not" "[ ! -e $A/Resources/Cores/eventCore.php ] && [ ! -e $A/Resources/ScanCore ]"
yes "its config.php has no --Sign In Upload Pass Window--" "! grep -q '^[$]SignInUploadPassWindow = ' $CONF && grep -q \"^\\\$ConfigVersion = 'v$OLDV';\" $CONF"
mkdir -p $W/files; echo clean > $W/files/a.txt; eicar $W/files/eicar.com
sed -i 's|^\$ScanBatchFiles = .*;|$ScanBatchFiles = 250;|' $CONF
sed -i "s|^\$ScheduledScanPaths = .*;|\$ScheduledScanPaths = '$W/files';|" $CONF
yes "two settings were changed in its config.php" "grep -q '^\$ScanBatchFiles = 250;' $CONF && grep -q \"^\\\$ScheduledScanPaths = '$W/files';\" $CONF"
run --app-scan-scheduled; is "v$OLDV runs its schedule, & finds a threat" 1; has "v$OLDV quarantines it" "quarantined as"; has "v$OLDV says how the run went" "The scan on a schedule scanned 1 of 1 path(s) & ended with status 1."
ID=$(quarantined | head -1)
yes "one file is in quarantine, & it is gone from where it was" "[ -n '$ID' ] && [ ! -e $W/files/eicar.com ]"
REPORT=$(ls $DATA/Reports/Scan-*.json 2>/dev/null | head -1)
yes "the run left a report" "[ -f '$REPORT' ]"
cp "$REPORT" $W/report-as-it-was.json
run --app-coverage-scheduled; is "v$OLDV checks coverage, which is not whole where a schedule was asked for & systemd is not running" 1
has "it is the first check" "  $FIRSTCHECK No check on a schedule has written down what it saw."
yes "v$OLDV wrote down what it saw" "[ \"\$(stat -c '%U %a' $STATE)\" = 'root 600' ]"
cp $STATE $W/state-as-it-was
EVENTS=$(evcount)
yes "v$OLDV kept events, & wrote down how its run went" "[ $EVENTS -gt 0 ] && [ \"\$(stat -c '%U %a' $RAN)\" = 'root 600' ]"
cp $RAN $W/ran-as-it-was
run -v; has "-v of v$OLDV counts the schedule as a check that failed, where a path is set & systemd is not running" "1 check(s) failed"

echo "== 2. v$NEWV is installed over it, from a tree unpacked beside it."
install "$NEW"; is "-fp from the tree of v$NEWV, over v$OLDV" 0
has "it says where the installation it replaced is kept" "The installation it replaced is kept at $KEPT."
lacks "nothing was left undone" "NOT DONE"; lacks "nothing was refused" "REFUSED"; lacks "nothing failed" "FAILED"; lacks "nothing was taken away, because v$NEWV retires nothing more" "REMOVED"
echo "$OUT" | grep "^  Installed " | cut -c1-200
run -v; has "v$NEWV reports its version" "HRProtect $NEWV"; lacks "nothing fails its checks" "check(s) failed"
has "v$NEWV runs the Engine v5.1.5ur" "  Engine     5.1.5ur, requires 5.1.5ur"; has "& its Environment Core v5.1.2r" "& its Environment Core 5.1.2r, requires 5.1.2r"
yes "the Environment Core of v$NEWV fetches the default branch for -u=edge, whatever its name" "grep -qF \"/archive/HEAD.tar.gz'\" $A/$ENVCORE && ! grep -qF 'archive/refs/heads/master' $A/$ENVCORE"
yes "the installation holds HRProtect's own tests, which v$OLDV did not ship" "[ -f $A/Documentation/Build/Tests/test_hrprotect_scan-cli.php ] && [ -f $A/Documentation/Build/Tests/hrprotect-upgrade.sh ] && [ ! -e $KEPT/Documentation/Build/Tests/test_hrprotect_scan-cli.php ]"
yes "what is kept is v$OLDV whole" "cmp -s $KEPT/protectCore.php '$OLD/protectCore.php' && cmp -s $KEPT/$ENVCORE '$OLD/$ENVCORE'"
yes "the config.php in use is the one v$NEWV carries, to the byte" "cmp -s $CONF '$NEW/Resources/config.php'"
yes "it names no path, & holds the setting v$NEWV adds" "grep -q \"^\\\$ScheduledScanPaths = '';\" $CONF && grep -q \"^\\\$ConfigVersion = 'v$NEWV';\" $CONF && grep -q '^[$]SignInUploadPassWindow = 5;' $CONF"
yes "the config.php of v$OLDV is kept, with its two settings" "grep -q '^\$ScanBatchFiles = 250;' $KEPT/Resources/config.php && grep -q \"^\\\$ScheduledScanPaths = '$W/files';\" $KEPT/Resources/config.php"
run --app-coverage; is "coverage is whole, because the config.php v$NEWV carries names no path" 0
has "ScanCore is ready, at the version of its pipeline in the Engine's library" "$(row ScanCore scanner ready 5.0.1 'It is the default scanner.')"
has "the Event Core is the Engine's, & is ready" "$(row 'Event Core' core ready 4.3.1r 'What is done & found is recorded.')"
has "the schedule is off" "$(row 'Scheduled scan' timer off - 'No path is set in --Scheduled Scan Paths--, so no scan is scheduled.')"; has "& so is the check on a schedule" "$(row 'Scheduled check' timer off - "$NOSYSTEMDCHECK")"
run --app-quarantine; is "the quarantine is listed" 0; has "what v$OLDV quarantined is still there" "$ID"
run --app-quarantine $ID; is "v$NEWV shows what is known of it" 0; has "it knows where the file was" "$W/files/eicar.com"
run --app-events; is "the events are listed" 0; has "the events v$OLDV kept are still read" "file.infected"; has "the event of its run with them" "schedule.finished"
yes "no event was lost, & none was kept by installing" "[ \$(evcount) = $EVENTS ]"
yes "what v$OLDV wrote down of its run & of its check is as it was, & so is its report" "cmp -s $RAN $W/ran-as-it-was && cmp -s $STATE $W/state-as-it-was && cmp -s '$REPORT' $W/report-as-it-was.json"

echo "== 3. The first check of coverage on a schedule after the upgrade."
MARK=$(evcount)
run --app-coverage-scheduled; is "the first check v$NEWV makes" 0
has "it compares with the check v$OLDV made" "  $NOCHANGE "; lacks "it is no first check" "$FIRSTCHECK"
yes "it keeps no event, because the schedule was unable then & is off now, & neither is ready" "[ \$(evcount) = $MARK ]"
yes "what it saw is written down, in a file that is root's & 0600, beside what v$OLDV wrote down of its run" "[ \"\$(stat -c '%U %a' $STATE)\" = 'root 600' ] && cmp -s $RAN $W/ran-as-it-was"
run --app-coverage-scheduled; is "the check after it" 0; has "the check after it finds nothing changed" "  $NOCHANGE "
run --setup --install-service; is "v$NEWV exits 0 from --setup --install-service" 0
has "it names the schedule of the scan" "Nothing here runs  protectCore.php --app-scan-scheduled  on a schedule."; has "& the schedule of the check" "Nothing here runs  protectCore.php --app-coverage-scheduled  on a schedule."
yes "no unit of HRProtect's was written to this machine" "! ls /etc/systemd/system/hrprotect-* >/dev/null 2>&1"

echo "== 4. The config.php of v$OLDV is put back, repaired & used."
cp $KEPT/Resources/config.php $CONF
MARK=$(evcount); cp $STATE $W/state-before-refusal
run --app-coverage-scheduled; is "a check with the config.php of v$OLDV" 1; has "it is refused by number" "HRProtect-28000"
has "it counts what is missing, & names both versions" "The config.php file is missing 1 required setting(s). Config version detected: v$OLDV. Config version required: v$NEWV."
has "it names the setting" "SignInUploadPassWindow"
lacks "it names nothing v$OLDV had" "ScheduledScanPaths"; lacks "it looks at no part" "What is watching"
yes "a check that was refused kept no event & wrote nothing down" "[ \$(evcount) = $MARK ] && cmp -s $STATE $W/state-before-refusal"
OUT=$(echo YES | php $P --config --repair 2>&1); ST=$?; is "--config --repair" 0; has "--config --repair says how many settings it adds" "This will ADD 1 setting(s)"
has "it shows the setting it adds, at the Engine's default" "\$SignInUploadPassWindow = 5"
has "it says the stamp moves" "The version stamp moves from v$OLDV to v$NEWV."; has "it says nothing else is changed" "No other value is changed. A backup is written first."
BACKUP=$(ls $CONF.hrprotect-*.bak 2>/dev/null | head -1)
yes "the backup it wrote is the config.php of v$OLDV, to the byte" "[ -n '$BACKUP' ] && cmp -s '$BACKUP' $KEPT/Resources/config.php"
OUT=$(php $P -fp 2>&1 </dev/null); ST=$?; is "-fp after the repair" 0
yes "the settings of v$OLDV are in use again, in a config.php of v$NEWV" "grep -q '^\$ScanBatchFiles = 250;' $CONF && grep -q \"^\\\$ScheduledScanPaths = '$W/files';\" $CONF && grep -q \"^\\\$ConfigVersion = 'v$NEWV';\" $CONF"
yes "the new setting is beside them, once" "[ \"\$(grep -c '^[$]SignInUploadPassWindow = 5;' $CONF)\" = '1' ]"
yes "every other line that sets a value is as v$OLDV had it, & in the order it had it" "[ -n \"\$(grep '^[$]' $KEPT/Resources/config.php)\" ] && [ \"\$(grep '^[$]' $CONF | grep -v -E '^[$]($ADDED) = ')\" = \"\$(grep '^[$]' $KEPT/Resources/config.php | grep -v -E '^[$]($ADDED) = ')\" ]"
yes "the config.php is root's & 0644" "[ \"\$(stat -c '%U %a' $CONF)\" = 'root 644' ]"
run --app-coverage; is "with the path of v$OLDV in use again & no systemd, the schedule is not watching" 1
has "its row says how the last run went, which v$OLDV wrote down" "runs it by hand. It last ran "; has "& what that run did" ", scanned 1 of 1 path(s) & ended with status 1."
run -v; has "-v counts its row as a check that failed" "1 check(s) failed"
MARK=$(evcount)
run --app-coverage-scheduled; is "a check then exits 1" 1
has "it says nothing stopped watching, because the schedule was off at the last check & is unable now" "  $NOCHANGE "; has "it says coverage is not whole" "Coverage is not whole. Scheduled scan is unable."
yes "& keeps no event of it" "[ \$(evcount) = $MARK ]"

echo "== 5. What v$OLDV quarantined is put back by v$NEWV, & a scan on the schedule finds it again."
run --app-restore $ID; is "v$NEWV restores what v$OLDV quarantined" 0; has "it says where" "Put back at $W/files/eicar.com"
yes "the file is back" "[ -f $W/files/eicar.com ]"
run --app-scan-scheduled; is "a run on the schedule finds it" 1; has "it is quarantined again" "quarantined as"; has "the run says how it went" "The scan on a schedule scanned 1 of 1 path(s) & ended with status 1."
ID2=$(quarantined | grep -vF "$ID" | head -1)
yes "it is in quarantine under another name, & gone from where it was" "[ -n '$ID2' ] && [ ! -e $W/files/eicar.com ]"
yes "what the check wrote down is still there after a scan, which removes what an earlier scan left" "[ \"\$(stat -c '%U %a' $STATE)\" = 'root 600' ]"

echo "== 6. The way back. -fp from the tree of v$OLDV installs, & v$NEWV is kept as the installation before it."
EVENTS=$(evcount); cp $STATE $W/state-of-new; cp $CONF $W/config-of-new
install "$OLD"; is "-fp from the tree of v$OLDV, over v$NEWV" 0; lacks "nothing was left undone" "NOT DONE"
has "it keeps the installation it replaced" "The installation it replaced is kept at $KEPT."
run -v; has "v$OLDV reports its version" "HRProtect $OLDV"; lacks "nothing fails its checks" "check(s) failed"; has "it runs the Engine v5.1.0r again" "  Engine     5.1.0r, requires 5.1.0r"
yes "what is kept is v$NEWV whole, with the config.php that was repaired" "cmp -s $KEPT/protectCore.php '$NEW/protectCore.php' && cmp -s $KEPT/Resources/config.php $W/config-of-new"
yes "the config.php in use is the one v$OLDV carries" "cmp -s $CONF '$OLD/Resources/config.php'"
run --app-coverage; is "v$OLDV says coverage is whole, with the config.php it carries" 0
run --app-events; is "v$OLDV lists the events" 0; has "it reads the event of what v$NEWV quarantined" "$ID2"; lacks "it calls none of them no event" "are not events"
yes "no event was lost" "[ \$(evcount) = $EVENTS ]"
run --app-quarantine; is "v$OLDV lists the quarantine" 0; has "what v$NEWV quarantined is in it" "$ID2"
yes "what the check of v$NEWV wrote down is left where it is, as it was" "cmp -s $STATE $W/state-of-new && [ \"\$(stat -c '%U %a' $STATE)\" = 'root 600' ]"
run --app-restore $ID2; is "v$OLDV restores what v$NEWV quarantined" 0; has "it says where" "Put back at $W/files/eicar.com"
run --app-scan $W/files; is "a scan by v$OLDV finds it again" 1; has "& quarantines it" "quarantined as"
MARK=$(evcount)
run --app-coverage-scheduled; is "a check by v$OLDV compares with the check v$NEWV made" 0; has "& finds nothing changed" "  $NOCHANGE "
yes "& keeps no event" "[ \$(evcount) = $MARK ]"

echo "== 7. v$NEWV is installed once more, & its next check compares with the last one made."
install "$NEW"; is "-fp from the tree of v$NEWV, over v$OLDV, a second time" 0; has "it keeps what it replaced" "The installation it replaced is kept at $KEPT."
run -v; has "v$NEWV reports its version" "HRProtect $NEWV"; lacks "nothing fails its checks" "check(s) failed"
MARK=$(evcount)
run --app-coverage-scheduled; is "the first check after coming back" 0; lacks "it is no first check" "$FIRSTCHECK"
has "it says nothing stopped watching" "  $NOCHANGE "; has "coverage is whole, because the config.php v$NEWV carries names no path" "Every part that is switched on is ready."
yes "& keeps no event" "[ \$(evcount) = $MARK ]"

echo "== 8. The other way in. v$NEWV is unpacked over an installation of v$OLDV, config.php left out, & repaired there."
mkdir $ASIDE; mv $A $ASIDE/Application-of-v$NEWV
install "$OLD"; is "v$OLDV is installed by hand once more" 0
sed -i 's|^\$ScanBatchFiles = .*;|$ScanBatchFiles = 250;|' $CONF
cp $CONF $W/config-in-place
tar -C "$NEW" --exclude='./Resources/config.php' -cf - . | tar --touch -xf - -C $A; UNPACKED="${PIPESTATUS[0]} ${PIPESTATUS[1]}"
yes "the whole release is unpacked over it, but for config.php" "[ '$UNPACKED' = '0 0' ] && cmp -s $P '$NEW/protectCore.php' && cmp -s $CONF $W/config-in-place"
run -v; is "v$NEWV does not run on the config.php of v$OLDV" 1; has "& says so by number" "HRProtect-28000"; has "& names the one setting" "Missing Variables: SignInUploadPassWindow"
run --app-scan $W/files; is "nor does a scan" 1; has "which is refused the same way" "HRProtect-28000"; lacks "& reads no file" "Files read"
OUT=$(php $P --config --repair 2>&1 </dev/null); ST=$?; is "--config --repair with nothing typed changes nothing & exits 1" 1; has "it says so" "Cancelled. Nothing was written."
yes "the config.php is as it was" "cmp -s $CONF $W/config-in-place"
OUT=$(echo YES | php $P --config --repair 2>&1); ST=$?; is "--config --repair, answered YES, in the installation" 0; has "it adds what is missing" "This will ADD 1 setting(s)"
OUT=$(php $P -fp 2>&1 </dev/null); ST=$?; is "-fp, run in the installation" 0
lacks "it takes nothing away, because v$NEWV retires nothing v$OLDV shipped" "REMOVED"; lacks "nothing was left undone" "NOT DONE"
DIFFERS=$(diff -rq "$NEW" $A 2>&1 | grep -v -xF "Files $NEW/Resources/config.php and $A/Resources/config.php differ" | grep -v -x "Only in $A/Resources: config.php.hrprotect-.*\.bak" | grep -v -xF "Only in $A/Resources: Cores")
yes "the installation differs from the tree of v$NEWV by its config.php & the backup of it, & by a folder v$OLDV left that holds its page & no code" "[ -z \"\$DIFFERS\" ] && { [ ! -e $A/Resources/Cores ] || [ \"\$(ls $A/Resources/Cores)\" = 'index.html' ]; }"
run -v; has "v$NEWV reports its version" "HRProtect $NEWV"; lacks "nothing fails its checks" "check(s) failed"; has "it runs the Engine v5.1.5ur" "  Engine     5.1.5ur, requires 5.1.5ur"
yes "the setting v$OLDV was given is still in use, in a config.php of v$NEWV" "grep -q '^\$ScanBatchFiles = 250;' $CONF && grep -q \"^\\\$ConfigVersion = 'v$NEWV';\" $CONF"
run --app-coverage; is "coverage is whole" 0; has "ScanCore is ready" "$(row ScanCore scanner ready 5.0.1 'It is the default scanner.')"; has "& so is the Event Core" "$(row 'Event Core' core ready 4.3.1r 'What is done & found is recorded.')"
eicar $W/files/eicar-again.com
run --app-scan $W/files; is "a scan finds a threat" 1; has "& quarantines it" "quarantined as"
echo
echo "upgrade to v$NEWV from v$OLDV: $PASS as expected, $FAIL not."
[ "$FAIL" = "0" ]
