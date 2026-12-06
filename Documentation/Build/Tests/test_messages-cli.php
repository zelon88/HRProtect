<?php
// HRProprietary Engine. The suite of the message checker, Documentation/Build/hrconvert2-messages-cli.php.
// It is un-reconciled, as the checker's own stamp ending ur says, & the application that wrote it enters it in its ENGINE_RECONCILIATION_ file.
//
//   sudo bash Documentation/Build/Tests/contained.sh php Documentation/Build/Tests/test_messages-cli.php
// Run it from the root of the application under test. A tree named after it is tested instead, & must be that root.
//
// The checker is run as a program of its own, exactly as the tree has it, from small applications this suite writes beneath its scratch
// folder. Each holds an entry point, a kernel, an Engine file, a pipeline & a catalogue, & each catalogue is written to say one thing.
// What is held here is which lines of a catalogue the checker holds to a call & which it counts apart: a block that names only files
// the application does not hold is another tree's, wherever those files are, a block that names a file of the Kernel's or the Engine's
// the application lacks is MISNAMED, & the sentence that says who raises a block is read in every form the Engine's catalogue writes one.
// Last the checker is run from the tree under test itself, which must pass, & every path it counts apart there must be one the tree lacks.
// What a call & a line must share to agree is not held here. The Engine's own catalogue & code hold that, in Part 7, as they always did.
//
// It writes only beneath its scratch folder, & removes nothing.

if (PHP_SAPI !== 'cli') { if (!headers_sent()) http_response_code(404); die(); }

if (!is_file('Documentation/Build/Tests/testlib-cli.php')) { fwrite(STDERR, 'Run this from the root of the application it tests. See Documentation/Build/Tests/README.txt.'.PHP_EOL); exit(64); }
require 'Documentation/Build/Tests/testlib-cli.php';

$tree = testTree(isset($argv[1]) ? $argv[1] : (string)getcwd());
requireContainment();

$checkerFile = $tree.'/Documentation/Build/hrconvert2-messages-cli.php';
if (!is_file($checkerFile)) testStop($checkerFile.' could not be read.');
$rule = str_repeat('-', 160);
$applicationCount = 0;
// The checker gives up root for the account that ran sudo, or for nobody, & nobody cannot read a scratch folder that is root's alone.
// Naming root as whoever ran sudo keeps it root, as the Engine's notes say, & it only reads.
putenv('SUDO_UID=0');
putenv('SUDO_GID=0');

// The files every application this suite writes holds. Each raises one warning, & the entry point one error as well.
function ordinaryFiles() {
  return array(
    'app.php' => "<?php\nwarningEntry('The entry point could not turn the widget.');\nerrorEntry('The widget is gone!', 100, FALSE);\n",
    'Resources/Kernel/kernel.php' => "<?php\nwarningEntry('The kernel saw the widget twice.');\n",
    'Resources/Engine/engine.php' => "<?php\nwarningEntry('The Engine dropped the widget.');\n",
    'Resources/Pipelines/Alpha/pipeline.php' => "<?php\nwarningEntry('The Alpha pipeline bent the widget.');\n"); }

// The blocks that document everything ordinaryFiles() raises, each naming the file that raises it.
function ordinaryBlocks() {
  return array(
    array('ERROR MESSAGE', '  ERROR!!! <TIMESTAMP>, <APPLICATION_NAME>-100, <SESSION_IDENTIFIER>: The widget is gone!'),
    array('WARNINGS ABOUT THE ENTRY POINT', '  The core raises these, from app.php.', '    WARNING!!! The entry point could not turn the widget.'),
    array('WARNINGS ABOUT THE KERNEL', '  The kernel raises these, from Resources/Kernel/kernel.php.', '    WARNING!!! The kernel saw the widget twice.'),
    array('WARNINGS ABOUT THE ENGINE', '  The Engine raises these, from Resources/Engine/engine.php.', '    WARNING!!! The Engine dropped the widget.'),
    array('WARNINGS ABOUT ALPHA', '  The Alpha pipeline raises these, from Resources/Pipelines/Alpha/pipeline.php.', '    WARNING!!! The Alpha pipeline bent the widget.')); }

// Writes an application into a folder of its own beneath the scratch folder, & runs the checker from its root.
// Gives back the exit status, everything the checker said, & the lines it said of each kind, keyed by the kind.
function checkApplication($files, $blocks) {
  global $applicationCount, $checkerFile, $tree, $rule;
  $applicationCount++;
  $root = makeFolder(scratchPath('application-'.$applicationCount), 0755);
  $catalogue = array();
  foreach ($blocks as $block) $catalogue[] = $rule."\n".implode("\n", $block)."\n".$rule."\n";
  $files['Documentation/ERROR_DESCRIPTIONS.txt'] = implode("\n\n", $catalogue);
  foreach ($files as $name => $text) {
    makeFolder(dirname($root.'/'.$name), 0755);
    writeScratchFile($root.'/'.$name, $text, 0644); }
  if (!chdir($root)) testStop($root.' could not be entered.');
  list ($status, $said) = runCommand(array('php', $checkerFile));
  if (!chdir($tree)) testStop($tree.' could not be entered again.');
  $kinds = array();
  foreach (array('UNDOCUMENTED', 'STALE', 'UNREADABLE', 'VAGUE', 'MISNAMED', 'APART') as $kind) {
    preg_match_all('/^  '.$kind.' +(.+)$/m', $said, $found);
    $kinds[$kind] = $found[1]; }
  return array($status, $said, $kinds); }

// Says whether a run found nothing: status 0, the closing sentence, & no line of any kind that is a finding.
function foundNothing($run) {
  return $run[0] === 0 && strpos($run[1], "\nEvery check passed.\n") !== FALSE && $run[2]['UNDOCUMENTED'] === array() && $run[2]['STALE'] === array()
    && $run[2]['UNREADABLE'] === array() && $run[2]['VAGUE'] === array() && $run[2]['MISNAMED'] === array(); }

// A block that documents one warning no call anywhere raises, beneath the sentence or sentences named.
function strayBlock($sentences) {
  return array_merge(array('WARNINGS ABOUT SOMETHING ELSE'), (array)$sentences, array('    WARNING!!! Nothing anywhere says this sentence at all.')); }


// Part 1. An application whose every call has a line, & whose every line has a call, passes, & nothing is counted apart.
$run = checkApplication(ordinaryFiles(), ordinaryBlocks());
check('1.1 an application whose calls & lines agree passes, & says how many of each it held', foundNothing($run)
  && strpos($run[1], '4 warnings & 1 errors each have a line of their own, & each of the 4 warnings the catalogue documents has a call that agrees with it.') !== FALSE, $run[1]);
check('1.2 nothing is counted apart, & nothing is said to be', $run[2]['APART'] === array() && strpos($run[1], 'held to nothing here') === FALSE, $run[1]);


// Part 2. What the checker found before is still found. A line no call agrees with, under a file the application holds, is STALE.
$run = checkApplication(ordinaryFiles(), array_merge(ordinaryBlocks(), array(strayBlock('  The Engine raises these, from Resources/Engine/engine.php.'))));
check('2.1 a line no call agrees with, in a block that names a file the application holds, is STALE, & the status is 1', $run[0] === 1 && count($run[2]['STALE']) === 1
  && strpos($run[2]['STALE'][0], 'Nothing anywhere says this sentence at all.') !== FALSE && $run[2]['APART'] === array(), $run[1]);
$run = checkApplication(ordinaryFiles(), array_merge(ordinaryBlocks(), array(strayBlock(array()))));
check('2.2 so is one in a block that names no file at all, which is held as it always was', $run[0] === 1 && count($run[2]['STALE']) === 1 && $run[2]['APART'] === array(), $run[1]);
$files = ordinaryFiles();
$files['Resources/Pipelines/Alpha/pipeline.php'] .= "warningEntry('The Alpha pipeline lost the widget.');\n";
$run = checkApplication($files, ordinaryBlocks());
check('2.3 a call no line agrees with is UNDOCUMENTED, & the status is 1', $run[0] === 1 && count($run[2]['UNDOCUMENTED']) === 1
  && strpos($run[2]['UNDOCUMENTED'][0], 'Resources/Pipelines/Alpha/pipeline.php:3') === 0, $run[1]);


// Part 3. A block that names only a file at the root of another application is counted apart, as it was from v4.3.2.
$run = checkApplication(ordinaryFiles(), array_merge(ordinaryBlocks(), array(strayBlock('  The core raises these, from otherCore.php.'))));
check('3.1 a block that names another application\'s entry point is counted apart, & that is no finding', foundNothing($run)
  && $run[2]['APART'] === array('otherCore.php is not in this tree, so 1 warning documented for it is held to nothing here.'), $run[1]);
check('3.2 the closing sentence counts it', strpos($run[1], 'each of the 4 warnings the catalogue documents has a call that agrees with it. 1 more are raised by files this tree does not hold, & are held to nothing here.') !== FALSE, $run[1]);


// Part 4. A block that names only a pipeline the application does not carry is counted apart too. Until this suite was written it was STALE.
$betaSentence = '  The Beta pipeline raises these, from Resources/Pipelines/Beta/pipeline.php.';
$run = checkApplication(ordinaryFiles(), array_merge(ordinaryBlocks(), array(strayBlock($betaSentence))));
check('4.1 a block that names a pipeline the application does not carry is counted apart, by its path', foundNothing($run)
  && $run[2]['APART'] === array('Resources/Pipelines/Beta/pipeline.php is not in this tree, so 1 warning documented for it is held to nothing here.'), $run[1]);
$files = ordinaryFiles();
$files['Resources/Pipelines/Beta/pipeline.php'] = "<?php\nwarningEntry('The Beta pipeline is here.');\n";
$run = checkApplication($files, array_merge(ordinaryBlocks(), array(array('WARNINGS ABOUT BETA', $betaSentence, '    WARNING!!! The Beta pipeline is here.', '    WARNING!!! Nothing anywhere says this sentence at all.'))));
check('4.2 the same block in an application that carries the pipeline is held, so its stray line is STALE', $run[0] === 1 && count($run[2]['STALE']) === 1 && $run[2]['APART'] === array(), $run[1]);
$run = checkApplication(ordinaryFiles(), array_merge(ordinaryBlocks(), array(strayBlock('  The Beta pipeline raises these, from /Resources/Pipelines/Beta/pipeline.php.'))));
check('4.3 a path written from a slash is the same path', foundNothing($run) && count($run[2]['APART']) === 1 && strpos($run[2]['APART'][0], 'Resources/Pipelines/Beta/pipeline.php is not in this tree') === 0, $run[1]);
$run = checkApplication(ordinaryFiles(), array_merge(ordinaryBlocks(), array(array('WARNINGS ABOUT TWO THINGS', $betaSentence, '    WARNING!!! Nothing anywhere says this sentence at all.',
  '    WARNING!!! Nor does anything say this other sentence.', '  The Alpha pipeline raises these, from Resources/Pipelines/Alpha/pipeline.php.', '    WARNING!!! Nor this third one, which Alpha is said to raise.'))));
check('4.4 a later sentence in one block names another file for the lines below it, so two lines are apart & the third is STALE', $run[0] === 1
  && $run[2]['APART'] === array('Resources/Pipelines/Beta/pipeline.php is not in this tree, so 2 warnings documented for it are held to nothing here.')
  && count($run[2]['STALE']) === 1 && strpos($run[2]['STALE'][0], 'Nor this third one') !== FALSE, $run[1]);
$run = checkApplication(ordinaryFiles(), array_merge(ordinaryBlocks(), array(strayBlock($betaSentence), array('WARNINGS ABOUT NOTHING NAMED', '    WARNING!!! Nor does anything say this other sentence.'))));
check('4.5 a rule ends what a sentence said, so a block after it that names no file is held', $run[0] === 1 && count($run[2]['APART']) === 1 && count($run[2]['STALE']) === 1
  && strpos($run[2]['STALE'][0], 'Nor does anything say this other sentence.') !== FALSE, $run[1]);


// Part 5. The sentence is read in each form the Engine's catalogue writes one in. Each form is tried with what it names absent, & with one of them held.
$forms = array(
  'raise these, for two pipelines' => array('  The Beta & Gamma pipelines raise these, from Resources/Pipelines/Beta/pipeline.php & Resources/Pipelines/Gamma/pipeline.php.'),
  'raises this' => array('  The Beta pipeline raises this, from Resources/Pipelines/Beta/pipeline.php.'),
  'raises them' => array('  Every one of these is from v9.9.9. The Beta pipeline raises them, from Resources/Pipelines/Beta/pipeline.php, for a widget.'),
  'raises these for something, from' => array('  The beta.php shared module raises these for the Beta pipeline, from Resources/Pipelines/Beta/pipeline.php.'),
  'raises these while something runs, from' => array('  The Beta pipeline raises these while a widget turns, from Resources/Pipelines/Beta/pipeline.php.'),
  'the first & the rest, over two lines' => array('  The Beta pipeline raises the first, from Resources/Pipelines/Beta/pipeline.php, & the Gamma pipeline the rest, from', '  Resources/Pipelines/Gamma/pipeline.php.'),
  'three files, over two lines' => array('  The Beta, Gamma & Delta pipelines raise these, from Resources/Pipelines/Beta/pipeline.php, Resources/Pipelines/Gamma/pipeline.php &', '  Resources/Pipelines/Delta/pipeline.php.'),
  'a folder, & the rest by name' => array('  The Beta, Gamma & Delta pipelines raise these, from the pipeline.php in each of Resources/Pipelines/Beta, Gamma &', '  Delta. Each is about a widget.'));
$formNumber = 0;
foreach ($forms as $formName => $sentences) {
  $formNumber++;
  $run = checkApplication(ordinaryFiles(), array_merge(ordinaryBlocks(), array(strayBlock($sentences))));
  check('5.'.$formNumber.'a the sentence that says '.$formName.' is read, so its block is counted apart where nothing it names is here', foundNothing($run) && count($run[2]['APART']) === 1
    && strpos($run[2]['APART'][0], 'Resources/Pipelines/Beta') !== FALSE, $run[1]);
  $files = ordinaryFiles();
  $files['Resources/Pipelines/Beta/pipeline.php'] = "<?php\n";
  $run = checkApplication($files, array_merge(ordinaryBlocks(), array(strayBlock($sentences))));
  check('5.'.$formNumber.'b & is held where the application holds one of them, so its stray line is STALE', $run[0] === 1 && count($run[2]['STALE']) === 1 && $run[2]['APART'] === array(), $run[1]); }
$files = ordinaryFiles();
$files['Resources/Pipelines/Gamma/pipeline.php'] = "<?php\n";
$run = checkApplication($files, array_merge(ordinaryBlocks(), array(strayBlock($forms['the first & the rest, over two lines']))));
check('5.9 a file the sentence names on its second line holds the block as well as one on its first', $run[0] === 1 && count($run[2]['STALE']) === 1 && $run[2]['APART'] === array(), $run[1]);
$run = checkApplication(ordinaryFiles(), array_merge(ordinaryBlocks(), array(array('WARNINGS ABOUT BETA', $betaSentence, '    WARNING!!! Nothing anywhere says this sentence at all.',
  '  The Beta pipeline raises these about a widget that is bent, from v9.9.9. ABOUT_WIDGETS.txt says how one is bent.', '    WARNING!!! Nor does anything say this other sentence.'))));
check('5.10 a sentence that names no file leaves the lines below it with whoever raised the lines above it', foundNothing($run)
  && $run[2]['APART'] === array('Resources/Pipelines/Beta/pipeline.php is not in this tree, so 2 warnings documented for it are held to nothing here.'), $run[1]);
$run = checkApplication(ordinaryFiles(), array_merge(ordinaryBlocks(), array(array('WARNINGS ABOUT BETA', $betaSentence, '  A widget is turned in a sandbox, as Resources/Engine/engine.php turns every one.',
  '    WARNING!!! Nothing anywhere says this sentence at all.'))));
check('5.11 a sentence that ended in a full stop does not run on, so a file the next line names is not the block\'s', foundNothing($run) && count($run[2]['APART']) === 1, $run[1]);
$run = checkApplication(ordinaryFiles(), array_merge(ordinaryBlocks(), array(array('WARNINGS ABOUT BETA', '  The Beta pipeline raises these, from Resources/Pipelines/Beta/pipeline.php, as', '  Resources/Engine/engine.php asks it to.',
  '    WARNING!!! Nothing anywhere says this sentence at all.'))));
check('5.12 one that did not end in a full stop runs on, so a file its next line names is the block\'s, & the block is held', $run[0] === 1 && count($run[2]['STALE']) === 1 && $run[2]['APART'] === array(), $run[1]);
$run = checkApplication(ordinaryFiles(), array_merge(ordinaryBlocks(), array(array('WARNINGS ABOUT BETA', '  The Beta pipeline raises these, from Resources/Pipelines/Beta/pipeline.php.',
  '    WARNING!!! Nothing anywhere says this sentence at all.', '      The Engine raises these too, from Resources/Engine/engine.php, in another application.', '    WARNING!!! Nor does anything say this other sentence.'))));
check('5.13 what is written beneath a warning is not a sentence that says who raises a block', foundNothing($run) && count($run[2]['APART']) === 1 && strpos($run[2]['APART'][0], 'so 2 warnings') !== FALSE, $run[1]);
$run = checkApplication(ordinaryFiles(), array_merge(ordinaryBlocks(), array(array('WARNINGS ABOUT BETA', '  The Beta pipeline raises these, from Resources/Pipelines/Beta/pipeline.php',
  '    WARNING!!! Nothing anywhere says this sentence at all.', '  Resources/Engine/engine.php has nothing to do with either of them.', '    WARNING!!! Nor does anything say this other sentence.'))));
check('5.14 a warning ends a sentence that had no full stop, so a line after the warning is not read on into it', foundNothing($run) && count($run[2]['APART']) === 1 && strpos($run[2]['APART'][0], 'so 2 warnings') !== FALSE, $run[1]);


// Part 6. A file of the Kernel's or the Engine's that a block names & the application lacks is a mistake in the catalogue, & is a finding.
$run = checkApplication(ordinaryFiles(), array_merge(ordinaryBlocks(), array(strayBlock('  The Engine raises these, from Resources/Engine/engnie.php.'))));
check('6.1 a block that names a file of the Engine\'s the application lacks is MISNAMED, with the line that names it, & the status is 1', $run[0] === 1 && count($run[2]['MISNAMED']) === 1
  && preg_match('/^Documentation\/ERROR_DESCRIPTIONS\.txt:[0-9]+ says Resources\/Engine\/engnie\.php raises a block/', $run[2]['MISNAMED'][0]) === 1, $run[1]);
check('6.2 its line is counted apart all the same, so it is said once & not called stale as well', $run[2]['STALE'] === array() && count($run[2]['APART']) === 1, $run[1]);
$run = checkApplication(ordinaryFiles(), array_merge(ordinaryBlocks(), array(strayBlock('  The kernel raises these, from Resources/Kernel/kernle.php.'), strayBlock('  The kernel raises these, from Resources/Kernel/kernle.php.'))));
check('6.3 one of the Kernel\'s is MISNAMED too, & once however many blocks name it', $run[0] === 1 && count($run[2]['MISNAMED']) === 1 && strpos($run[2]['MISNAMED'][0], 'Resources/Kernel/kernle.php') !== FALSE, $run[1]);
$run = checkApplication(ordinaryFiles(), array_merge(ordinaryBlocks(), array(strayBlock('  The Engine raises these, from Resources/Engine/engine.php & Resources/Engine/Cores/goneCore.php.'))));
check('6.4 a block that names one file of the Engine\'s that is here & one that is not is MISNAMED, & held, so its stray line is STALE', $run[0] === 1 && count($run[2]['MISNAMED']) === 1
  && count($run[2]['STALE']) === 1 && $run[2]['APART'] === array(), $run[1]);
check('6.5 a pipeline the application does not carry is never MISNAMED, because an application carries only what it adopts', TRUE === (function () use ($betaSentence) {
  $run = checkApplication(ordinaryFiles(), array_merge(ordinaryBlocks(), array(strayBlock($betaSentence))));
  return $run[2]['MISNAMED'] === array(); })());


// Part 7. The tree under test. Its own catalogue & its own code pass, & every path counted apart is one the tree does not hold.
if (!chdir($tree)) testStop($tree.' could not be entered.');
list ($treeStatus, $treeSaid) = runCommand(array('php', $checkerFile));
preg_match_all('/^  APART +(.+?) (?:is|are) not in this tree, so ([0-9]+) warnings? documented for (?:it|them) (?:is|are) held to nothing here\.$/m', $treeSaid, $treeApart);
check('7.1 the tree\'s own code & catalogue pass the checker the tree carries', $treeStatus === 0 && strpos($treeSaid, "\nEvery check passed.\n") !== FALSE, $treeSaid);
$heldApart = array();
foreach ($treeApart[1] as $pathList) foreach (explode(', ', $pathList) as $pathApart) if (file_exists($tree.'/'.$pathApart)) $heldApart[] = $pathApart;
check('7.2 every path it counts apart is one the tree does not hold', $heldApart === array(), implode(', ', $heldApart));
preg_match('/([0-9]+) more are raised by files this tree does not hold/', $treeSaid, $treeMore);
check('7.3 the lines it counts apart, path by path, add up to the number its closing sentence gives', array_sum($treeApart[2]) === (int)($treeMore[1] ?? 0), $treeSaid);
$kernelOrEngineApart = array();
foreach ($treeApart[1] as $pathList) foreach (explode(', ', $pathList) as $pathApart) if (preg_match('/^Resources\/(?:Kernel|Engine)\//', $pathApart) === 1) $kernelOrEngineApart[] = $pathApart;
check('7.4 no file of the Kernel\'s or the Engine\'s is among them', $kernelOrEngineApart === array(), implode(', ', $kernelOrEngineApart));

finish('test_messages');
