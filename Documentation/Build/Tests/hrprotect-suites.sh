#!/bin/bash
# HRProtect v1.0.1 on the HRProprietary Engine v5.1.7. Runs every suite that can be run from HRProtect's root, as many times as it is told.
#
#   sudo bash Documentation/Build/Tests/hrprotect-suites.sh RESULTS [ROUNDS]
#
# It is typed in the root of the tree under test. RESULTS is a folder that does not exist yet, named from the filesystem root, which this
# makes & writes in & leaves there. ROUNDS is how many times every suite is run, from 1 to 99, & is 1 where none is given.
#
# It measures nothing by itself. Each suite is run by the command its own header gives, & judged by its exit status.
#   The Engine's own: every test_*-cli.php of this folder that is not HRProtect's, but six. test_starter-cli.php is the acceptance test of
#   the Engine's Starter, & is run from the Starter's assembly. The other five each test a pipeline or a module HRProtect does not adopt, &
#   stop where the tree holds none: test_limits-cli.php the Identify pipeline, test_gate_programs-cli.php the gates' programs,
#   test_outputs-cli.php the OCR pipeline, test_pipeline_output-cli.php the LaTeX pipeline & test_session_files-cli.php a work folder.
#   Each of the six is named in the summary as left out, so that none is forgotten. A suite that is left out & whose pipeline the tree
#   does hold stops this runner, so that the list cannot fall behind the tree.
#   Four of the Engine's install the application or build a sandbox as root, & say that they run only inside contained-install.sh:
#   test_folders-cli.php, test_listener-cli.php, test_pdf_pages-cli.php & test_sandbox_root-cli.php. Each is run there. Every other suite
#   is run inside contained.sh.
#   HRProtect's six: every test_hrprotect_*-cli.php, each handed this tree.
# The quality system HonestRepair works by has the Engine exercised at least ten times for each version of a product. Ten rounds is that.
#
# What each run printed is kept in RESULTS/round-N/SUITE.txt. RESULTS/summary.txt holds one line for each run: the round, the suite, its
# exit status, its seconds & the last line it printed, which is the suite's own count. Its last line says how the whole went:
#   ALL PASSED. 310 suite runs in 10 round(s), with 39580 checks counted from the suites' own last lines.
#   NOT ALL PASSED. 1 of 310 suite runs did not exit 0.
# That line is printed as well, after one line for each round. It exits 0 only where every run exited 0, 1 where one did not, & 4 where
# it stopped before it ran anything. A suite that runs past forty minutes is ended, & its run is counted as one that did not exit 0.
#
# It removes nothing & changes nothing in the tree. Each suite refuses a tree it could write to, & inside either runner it can write to none.
RESULTS=${1:-}; ROUNDS=${2:-1}
TESTS=Documentation/Build/Tests
stop() { echo "STOPPED. $1 Nothing was run. See $TESTS/README_HRPROTECT.txt." >&2; exit 4; }
[ "$(id -u)" = "0" ] || stop "It is not running as root, & contained.sh needs root."
[ -f protectCore.php ] && [ -f $TESTS/contained.sh ] && [ -f $TESTS/contained-install.sh ] && [ -f $TESTS/testlib-cli.php ] || stop "It is not typed in the root of a tree of HRProtect's."
case "$RESULTS" in /*) ;; *) stop "Name the results folder from the filesystem root.";; esac
[ -e "$RESULTS" ] && stop "$RESULTS is already there. RESULTS is a folder this makes."
[ -d "$(dirname "$RESULTS")" ] || stop "$(dirname "$RESULTS") is not a folder."
case "$ROUNDS" in ''|*[!0-9]*) stop "ROUNDS is a number from 1 to 99.";; esac
[ "$ROUNDS" -ge 1 ] && [ "$ROUNDS" -le 99 ] || stop "ROUNDS is a number from 1 to 99."
TREE=$(pwd -P)
LEFTOUT="test_starter-cli.php test_limits-cli.php test_gate_programs-cli.php test_outputs-cli.php test_pipeline_output-cli.php test_session_files-cli.php"
INSTALLS="test_folders-cli.php test_listener-cli.php test_pdf_pages-cli.php test_sandbox_root-cli.php"
# What each suite that is left out for want of a pipeline or a module looks for. Where the tree holds it, the suite is no longer one to leave out.
[ -e Resources/Pipelines/Identify/pipeline.php ] && stop "The tree holds the Identify pipeline, so test_limits-cli.php is no longer one to leave out."
[ -e Resources/Pipelines/Gates/obj.php ] && stop "The tree holds the gates' programs, so test_gate_programs-cli.php is no longer one to leave out."
[ -e Resources/Pipelines/OCR/pipeline.php ] && stop "The tree holds the OCR pipeline, so test_outputs-cli.php is no longer one to leave out."
[ -e Resources/Pipelines/LaTeX/pipeline.php ] && stop "The tree holds the LaTeX pipeline, so test_pipeline_output-cli.php is no longer one to leave out."
[ -e Resources/Pipelines/Shared/workFolder.php ] && stop "The tree holds a work folder, so test_session_files-cli.php is no longer one to leave out."
OURS=$(ls $TESTS/test_hrprotect_*-cli.php 2>/dev/null | sed "s|^$TESTS/||" | sort)
THEIRS=$(ls $TESTS/test_*-cli.php 2>/dev/null | sed "s|^$TESTS/||" | grep -v '^test_hrprotect_' | sort)
for LEFT in $LEFTOUT; do THEIRS=$(echo "$THEIRS" | grep -v -x -F "$LEFT"); done
[ -n "$OURS" ] && [ -n "$THEIRS" ] || stop "The folder $TESTS holds no suite of HRProtect's, or none of the Engine's."
mkdir "$RESULTS" || stop "$RESULTS could not be made."
SUMMARY=$RESULTS/summary.txt
RUNS=0; BAD=0; CHECKS=0
for LEFT in $LEFTOUT; do echo "left out  $LEFT, which is not run from HRProtect's root" >> "$SUMMARY"; done
for ROUND in $(seq 1 "$ROUNDS"); do
  mkdir "$RESULTS/round-$ROUND"
  ROUNDBAD=0; ROUNDRUNS=0
  for SUITE in $THEIRS $OURS; do
    KEPT=$RESULTS/round-$ROUND/${SUITE%.php}.txt
    START=$(date +%s)
    # A suite of HRProtect's is handed the tree it tests. A suite of the Engine's tests the tree it is typed in.
    RUNNER=$TESTS/contained.sh
    case " $INSTALLS " in *" $SUITE "*) RUNNER=$TESTS/contained-install.sh;; esac
    case "$SUITE" in
      test_hrprotect_*) timeout 2400 bash $RUNNER php $TESTS/$SUITE "$TREE" > "$KEPT" 2>&1 </dev/null; STATUS=$?;;
      *)                timeout 2400 bash $RUNNER php $TESTS/$SUITE > "$KEPT" 2>&1 </dev/null; STATUS=$?;;
    esac
    LAST=$(tail -n 1 "$KEPT" | cut -c1-200)
    echo "round $ROUND  $SUITE  exit=$STATUS  seconds=$(( $(date +%s) - START ))  $LAST" >> "$SUMMARY"
    RUNS=$((RUNS+1)); ROUNDRUNS=$((ROUNDRUNS+1))
    if [ "$STATUS" != "0" ]; then BAD=$((BAD+1)); ROUNDBAD=$((ROUNDBAD+1)); fi
    # The count is the suite's own, read from the last line it printed, which says how many checks it made.
    COUNTED=$(echo "$LAST" | sed -n 's/^[A-Za-z0-9_]*: \([0-9][0-9]*\) checks, [0-9][0-9]* passed, [0-9][0-9]* failed\.$/\1/p')
    [ -n "$COUNTED" ] && CHECKS=$((CHECKS+COUNTED))
  done
  echo "round $ROUND of $ROUNDS: $ROUNDRUNS suite runs, $ROUNDBAD did not exit 0."
done
if [ "$BAD" = "0" ]; then VERDICT="ALL PASSED. $RUNS suite runs in $ROUNDS round(s), with $CHECKS checks counted from the suites' own last lines."
else VERDICT="NOT ALL PASSED. $BAD of $RUNS suite runs did not exit 0."; fi
echo "$VERDICT" >> "$SUMMARY"
echo "$VERDICT"
[ "$BAD" = "0" ]
