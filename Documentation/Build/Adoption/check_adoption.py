#!/usr/bin/env python3
# / HRProtect v1.0.1. Holds an application's copy of the HRProprietary Engine to the Engine as its maintainer distributes it.
# / Usage: python3 -I -B Documentation/Build/Adoption/check_adoption.py <the Engine's own tree> <application tree>
# / It needs the Engine's own tree beside the application's, so it is not one of the checks that run from an application's root alone.
# / Through v0.0.9 it was kept in an archive of tests outside the tree. It is in the tree from v1.0.0, with the scripts it checks.
# / It reads both trees & changes neither. It writes into one folder of its own, which the system gives it & takes away again: the catalogue
# / as the scripts write it, & a copy of the application tree, in which the Engine's own tool writes each approval record & README again.
# /   KEPT        Every file the Engine distributes under Resources/Kernel, Resources/Engine & Documentation is in the tree, & so is every
# /               file of each pipeline the contract accepts. Four kinds are left out on purpose: the record another application keeps of
# /               its own reconciliation, the logo of another application, a pipeline the contract does not accept, & the security policy,
# /               Documentation/SECURITY.md & .txt, which each repository holds as its own & the Purple Team writes for it.
# /   MARKS       A file of the kernel's or the Engine's that is the Engine's but for its stamps carries the lineage mark r on its stamp &
# /               on the version it declares, & carries ur nowhere, & each pin it holds of another file carries r too, from v1.0.0. One the
# /               application changed carries ur on both, & no pin it holds is without a mark. A file with no stamp is the Engine's byte
# /               for byte. A tool beneath Documentation/Build that the application changed carries ur on its stamp.
# /   GUARDS      A file of an accepted pipeline that differs from the Engine's differs only in the name its guard gives, & carries no lineage mark.
# /               From v1.0.1 one may hold a change of the application's, as a file of the Engine's may. It then carries ur on the stamp in its
# /               header, & the reconciliation file names the change on the line that lists it. The version a pipeline declares never carries
# /               a mark, because the Engine's Pipeline Core refuses a pin that does.
# /   RECORDS     Each approval record & each pipeline's README is what the Engine's own tool writes from the tree's manifest. The tool is
# /               run in a copy of the tree, with --refresh & with --readme, & must change none of them. Its --check does not compare
# /               facts, & counts audits nobody has made yet, which is the maintainer's work & no fault of the tree's.
# /   DOCUMENTS   Every line of every document of the Engine's is in the tree's, in the Engine's order. A document the application added to
# /               is exactly what the scripts write from the Engine's, & every other is the Engine's byte for byte. An approval record is
# /               left to RECORDS, from v1.0.1.
# /   RECORD      The files that differ from the Engine's by more than a mark, & the files the tree adds to the Engine's folders, are the
# /               files the reconciliation file lists under --What Differs From The Engine As It Is Distributed--, no more & no fewer.
# /   ARGUMENTS   Every function the Engine's kernel, Engine & accepted pipelines define is defined in the same file with the same arguments.
# /   MODES       A file of the tree may be executed only where it is a shell script the Engine distributes as one that may be. Every other
# /               file is 0644. The Engine distributes one document as 0755, & an application's copy of it is 0644 as every document is.
# / Until v0.0.9 it held a tree to a starter kit, by version: a file that differed declared a later version than the kit's. From the Engine's
# / v4.3.1 a stamp carries a lineage mark instead, r where a copy is the Engine's & ur where the application changed it, & this holds a tree to that.
# / What it cannot see: whether a changed function still does what it did. The unit tests & the reconciliation file say that.
import glob
import importlib.util
import os
import re
import shutil
import subprocess
import sys
import tempfile

sys.dont_write_bytecode = True
HERE = os.path.dirname(os.path.abspath(__file__))
SECTION = '--What Differs From The Engine As It Is Distributed--'
MARK = re.compile(rb"(v[0-9]+(?:\.[0-9]+)+)(u?r)\b")
HEADER_STAMP = re.compile(rb"^(?:// /|# /) (v[0-9]+(?:\.[0-9]+)+)(u?r)?\.$", re.M)
DECLARED = re.compile(rb"^\$\w*Version\s*=\s*'(v[0-9]+(?:\.[0-9]+)+)(u?r)?';", re.M)
# / A suite of the Engine's says whose it is & of which release on one line, & carries no stamp of the other shape.
SUITE_STAMP = re.compile(rb"^// HRProprietary Engine (v[0-9]+(?:\.[0-9]+)+)(u?r)?\. ", re.M)
BARE_PIN = re.compile(rb"'[A-Za-z]+\.php' => 'v[0-9]+(?:\.[0-9]+)+'")
GUARD = re.compile(rb"die\('ERROR!!! [A-Za-z0-9]+-34000, ")
FAULTS = []


def with_marks(data):
    # / What an application's copy of one of the Engine's files is: the first stamp line of its header, the version it declares & each pin it holds carry r.
    data = re.sub(rb"^((?:// /|# /) v[0-9]+(?:\.[0-9]+)+)(\.)$", rb'\1r\2', data, count=1, flags=re.M)
    data = re.sub(rb"^(\$\w*Version\s*=\s*'v[0-9]+(?:\.[0-9]+)+)(';)", rb'\1r\2', data, flags=re.M)
    return re.sub(rb"('[A-Za-z]+\.php' => 'v[0-9]+(?:\.[0-9]+)+)(')", rb'\1r\2', data)


def report(check, message):
    FAULTS.append(check)
    print('  %-10s %s' % (check, message))


def files_below(root, folders):
    found = []
    for folder in folders:
        for base, dirs, files in os.walk(os.path.join(root, folder)):
            for name in files:
                found.append(os.path.relpath(os.path.join(base, name), root))
    return sorted(found)


def read_bytes(path):
    return open(path, 'rb').read()


def functions_of(text):
    return {name: re.sub(r'\s+', ' ', arguments.strip()) for name, arguments in re.findall(r'^[ \t]*function\s+(\w+)\s*\(([^)]*)\)', text, re.M)}


def accepted_pipelines(tree):
    # / The pipelines the contract accepts, read from its text without running it.
    text = open(os.path.join(tree, 'Resources', 'Contract', 'app-engine-config.php'), encoding='utf-8').read()
    found = re.search(r"^\$EngineAcceptedPipelines\s*=\s*array\((.*?)\);", text, re.M | re.S)
    return re.findall(r"'([A-Za-z0-9_-]+)'\s*=>", found.group(1)) if found else []


def marks_of(tree_text):
    # / The marks a file carries on its stamp & on the version it declares, each as '', 'r' or 'ur'. None where the file has neither.
    marks = []
    for pattern in (HEADER_STAMP, DECLARED):
        match = pattern.search(b'\n'.join(tree_text.split(b'\n')[:60]) if pattern is HEADER_STAMP else tree_text)
        if match:
            marks.append((match.group(2) or b'').decode())
    return marks


def main():
    engine, tree = os.path.abspath(sys.argv[1]), os.path.abspath(sys.argv[2])
    records = glob.glob(os.path.join(tree, 'Documentation', 'ENGINE_RECONCILIATION_*.txt'))
    own_record = os.path.relpath(records[0], tree) if len(records) == 1 else ''
    pipelines = accepted_pipelines(tree)
    engine_files = files_below(engine, ['Resources/Kernel', 'Resources/Engine', 'Documentation'] + ['Resources/Pipelines/' + name for name in pipelines])
    # / The Engine's repository holds a security policy of its own from v5.1.1, as every repository does. It is the policy of that repository
    # / & no document of the Engine's, so an application neither takes it nor is held to it.
    engine_files = [name for name in engine_files if name not in ('Documentation/SECURITY.md', 'Documentation/SECURITY.txt')]
    print('Checking %d files the Engine distributes against %s, with the pipelines %s.' % (len(engine_files), tree, ', '.join(pipelines) or 'none'))
    if not pipelines:
        report('KEPT', 'The contract of the tree accepts no pipeline that could be read from Resources/Contract/app-engine-config.php')
    # / KEPT.
    present = []
    for name in engine_files:
        another_record = re.match(r'Documentation/ENGINE_RECONCILIATION_\w+\.txt$', name) and name != own_record
        another_logo = name.startswith('Documentation/Logos/') and os.path.basename(name) not in ('index.html', 'HRProprietary_banner.png')
        if os.path.isfile(os.path.join(tree, name)):
            present.append(name)
        elif not another_record and not another_logo:
            report('KEPT', name + ' is the Engine\'s & is not in the tree. An application takes no file from the Engine')
    added = [name for name in files_below(tree, ['Resources/Kernel', 'Resources/Engine', 'Documentation/Build'] + ['Resources/Pipelines/' + name for name in pipelines]) if name not in engine_files]
    # / MARKS, & which files differ by more than a mark.
    differing = []
    for name in present:
        engine_text, tree_text = read_bytes(os.path.join(engine, name)), read_bytes(os.path.join(tree, name))
        of_engine = name.startswith(('Resources/Kernel/', 'Resources/Engine/'))
        if engine_text == tree_text:
            if of_engine and (HEADER_STAMP.search(b'\n'.join(engine_text.split(b'\n')[:60])) or DECLARED.search(engine_text)):
                report('MARKS', name + ' is the Engine\'s byte for byte & carries no lineage mark. An application\'s copy carries r')
            continue
        if of_engine and MARK.sub(rb'\1', tree_text) == engine_text:
            marks = marks_of(tree_text)
            if any(mark.group(2) == b'ur' for mark in MARK.finditer(tree_text)):
                report('MARKS', name + ' is the Engine\'s but for its stamps & carries ur. Only a file the application changed does')
            elif not marks or any(mark != 'r' for mark in marks):
                report('MARKS', name + ' is the Engine\'s but for its stamps, & its stamp or the version it declares carries no r')
            elif tree_text != with_marks(engine_text):
                # / A pin is an exact match against the stamp of the file it names, so one that lacks the mark names a file this tree does not hold.
                wrong = [mine for mine, theirs in zip(tree_text.split(b'\n'), with_marks(engine_text).split(b'\n')) if mine != theirs]
                report('MARKS', name + ' carries the mark on its stamp & not on every pin it holds, or on a line that is not a stamp: ' + wrong[0].decode('utf-8', 'replace').strip())
            continue
        differing.append(name)
        if of_engine or name.startswith('Documentation/Build/'):
            marks = marks_of(tree_text)
            # / From v1.0.1 a suite of the Engine's that the application changed carries ur on the line that names its release.
            suite = SUITE_STAMP.search(b'\n'.join(tree_text.split(b'\n')[:6])) if name.startswith('Documentation/Build/Tests/') else None
            if suite and not marks:
                marks = [(suite.group(2) or b'').decode()]
            if name.endswith(('.php', '.py', '.sh')) and (not marks or any(mark != 'ur' for mark in marks)):
                report('MARKS', name + ' differs from the Engine\'s, & its stamp or the version it declares does not carry ur')
            # / A file the application changed is held to no text of the Engine's, so each pin it holds is held alone. One with no mark names a file this tree does not hold.
            bare = [line for line in tree_text.split(b'\n') if of_engine and BARE_PIN.search(line)]
            if bare:
                report('MARKS', name + ' differs from the Engine\'s, & a pin it holds carries no lineage mark: ' + bare[0].decode('utf-8', 'replace').strip())
    # / GUARDS.
    changed_pipeline_files = []
    for name in list(differing):
        if not name.startswith('Resources/Pipelines/') or not name.endswith('.php'):
            continue
        engine_text, tree_text = read_bytes(os.path.join(engine, name)), read_bytes(os.path.join(tree, name))
        stamp = HEADER_STAMP.search(b'\n'.join(tree_text.split(b'\n')[:60]))
        mark = (stamp.group(2) or b'').decode() if stamp else ''
        declared = DECLARED.search(tree_text)
        if len(GUARD.findall(tree_text)) != 1:
            report('GUARDS', name + ' does not hold one guard, as every file of a pipeline does')
        elif declared and declared.group(2):
            report('GUARDS', name + ' declares a version that carries a lineage mark. The Pipeline Core refuses a pin that carries one')
        elif GUARD.sub(b'GUARD', tree_text) == GUARD.sub(b'GUARD', engine_text):
            if mark:
                report('GUARDS', name + ' differs from the Engine\'s only in the name its guard gives, & its stamp carries ' + mark + '. Only a file the application changed carries a mark')
        else:
            changed_pipeline_files.append(name)
            if mark != 'ur':
                report('GUARDS', name + ' differs from the Engine\'s by more than the name its guard gives, & its stamp does not carry ur. A pipeline is adopted whole, or its change is marked & recorded')
    # / RECORDS.
    written_by_tool = ['Documentation/DEPENDENCY_APPROVALS.txt'] + ['Resources/Pipelines/%s/%s' % (pipeline, name) for pipeline in pipelines for name in ('DEPENDENCY_APPROVALS.txt', 'README.md')]
    with tempfile.TemporaryDirectory() as scratch:
        copy = os.path.join(scratch, 'tree')
        shutil.copytree(tree, copy, symlinks=True)
        for word in ('--refresh', '--readme'):
            ran = subprocess.run([sys.executable, '-I', '-B', os.path.join(copy, 'Documentation', 'Build', 'engine-approvals.py'), word], cwd=copy, stdout=subprocess.PIPE, stderr=subprocess.STDOUT, stdin=subprocess.DEVNULL)
            if ran.returncode != 0:
                report('RECORDS', 'The Engine\'s own tool could not be run with %s in a copy of the tree: %s' % (word, ran.stdout.decode('utf-8', 'replace').strip().split('\n')[-1][:200]))
        for name in written_by_tool:
            if not os.path.isfile(os.path.join(tree, name)):
                report('RECORDS', name + ' is not in the tree. Every pipeline carries its approval record & its README')
            elif not os.path.isfile(os.path.join(copy, name)) or read_bytes(os.path.join(copy, name)) != read_bytes(os.path.join(tree, name)):
                report('RECORDS', name + ' is not what the Engine\'s own tool writes from the manifest. Run engine-approvals.py with --refresh & with --readme')
    # / DOCUMENTS.
    spec = importlib.util.spec_from_file_location('add_to_engine_documents', os.path.join(tree, 'Documentation', 'Build', 'add_to_engine_documents.py'))
    additions_tool = importlib.util.module_from_spec(spec)
    spec.loader.exec_module(additions_tool)
    expected = {name: text.encode('utf-8') for name, text in additions_tool.build(engine, additions_tool.read_additions(os.path.join(HERE, 'engine_document_additions.txt'))).items()}
    catalogue = 'Documentation/ERROR_DESCRIPTIONS.txt'
    with tempfile.TemporaryDirectory() as scratch:
        written = os.path.join(scratch, 'catalogue')
        made = subprocess.run([sys.executable, '-I', '-B', os.path.join(HERE, 'adopt_error_descriptions.py'), os.path.join(engine, catalogue), tree, os.path.join(HERE, 'errors_header_lines.txt'), os.path.join(HERE, 'errors_guards.txt'), os.path.join(HERE, 'errors_block.txt'), written], stdout=subprocess.PIPE, stderr=subprocess.PIPE, stdin=subprocess.DEVNULL, universal_newlines=True)
        if made.returncode != 0:
            report('DOCUMENTS', 'The catalogue could not be written from the Engine\'s. ' + (made.stdout + made.stderr).strip()[:200])
        else:
            expected[catalogue] = read_bytes(written)
    for name in present:
        if not name.startswith('Documentation/') or not name.endswith(('.txt', '.md')) or name == own_record or name.startswith(('Documentation/Build/hrconvert2-', 'Documentation/Build/engine-')):
            continue
        # / The record of the Engine's half is written by the Engine's tool from this tree's manifest, & RECORDS holds it to that. From the
        # / Engine's v5.1.7 its own copy holds approvals the register gives the Engine & not this application, so it is held to no line of the Engine's.
        if name in written_by_tool:
            continue
        engine_lines = read_bytes(os.path.join(engine, name)).split(b'\n')
        tree_text = read_bytes(os.path.join(tree, name))
        if not additions_tool.is_subsequence(engine_lines, tree_text.split(b'\n')):
            position, missing = 0, b''
            tree_lines = tree_text.split(b'\n')
            for line in engine_lines:
                try:
                    position = tree_lines.index(line, position) + 1
                except ValueError:
                    missing = line
                    break
            report('DOCUMENTS', '%s lacks a line of the Engine\'s, or holds it out of order: "%s". Put it back as the Engine wrote it' % (name, missing.decode('utf-8', 'replace')[:90]))
        elif name in expected and tree_text != expected[name]:
            report('DOCUMENTS', name + ' is not what the scripts write from the Engine\'s. Put the addition in the additions file & run adopt.sh')
        elif name not in expected and name in differing:
            report('DOCUMENTS', name + ' differs from the Engine\'s & no script adds to it. Put the addition in the additions file & run adopt.sh')
    # / RECORD.
    listed = set()
    if len(records) != 1:
        report('RECORD', 'The tree holds %d reconciliation files, & it must hold one, its own' % len(records))
    else:
        text = open(records[0], encoding='utf-8').read()
        start = text.find('\n' + SECTION + '\n')
        section = text[start:text.find('\n' + '-' * 160, start + 1)] if start >= 0 else ''
        # / A file is listed by a line that names it & says why on the same line. A name with nothing beside it is said to be not carried.
        listed = set(re.findall(r'^  ((?:Resources|Documentation)/\S+) {2,}\S', section, re.M))
        if not listed:
            report('RECORD', os.path.basename(records[0]) + ' lists no file under ' + SECTION)
        recorded = set(differing + added) - {own_record}
        for name in sorted(recorded - listed):
            report('RECORD', '%s differs from the Engine\'s, or is added to it, & %s does not list it. Enter it there, or put the Engine\'s file back' % (name, os.path.basename(records[0])))
        for name in sorted(listed - recorded):
            report('RECORD', '%s is listed in %s & is the Engine\'s, or is not in the tree. Take it out of the list' % (name, os.path.basename(records[0])))
        # / A pipeline's file that holds a change is listed with the change's number, & one that differs by its guard alone is listed with none.
        for name in sorted(set(differing) & listed):
            if not name.startswith('Resources/Pipelines/') or not name.endswith('.php'):
                continue
            names_change = re.search(r'^  ' + re.escape(name) + r' {2,}Change [0-9]+', section, re.M) is not None
            if name in changed_pipeline_files and not names_change:
                report('RECORD', '%s holds a change of the application\'s, & the line that lists it in %s does not begin with the change\'s number, as  Change 17.' % (name, os.path.basename(records[0])))
            elif name not in changed_pipeline_files and names_change:
                report('RECORD', '%s differs from the Engine\'s only in the name its guard gives, & %s lists it with a change' % (name, os.path.basename(records[0])))
    # / ARGUMENTS.
    for name in present:
        if not name.endswith('.php') or not name.startswith('Resources/'):
            continue
        engine_functions = functions_of(read_bytes(os.path.join(engine, name)).decode('utf-8', 'replace'))
        tree_functions = functions_of(read_bytes(os.path.join(tree, name)).decode('utf-8', 'replace'))
        for function, arguments in sorted(engine_functions.items()):
            if function not in tree_functions:
                report('ARGUMENTS', '%s no longer defines %s(), which the Engine\'s does' % (name, function))
            elif tree_functions[function] != arguments:
                report('ARGUMENTS', '%s defines %s(%s), & the Engine\'s defines %s(%s). A signature is not changed' % (name, function, tree_functions[function], function, arguments))
    # / MODES.
    for base, dirs, files in os.walk(tree):
        dirs.sort()
        for name in sorted(files):
            relative = os.path.relpath(os.path.join(base, name), tree)
            mode = os.stat(os.path.join(base, name)).st_mode & 0o777
            engine_copy = os.path.join(engine, relative)
            is_program = name.endswith('.sh') and os.path.isfile(engine_copy) and (os.stat(engine_copy).st_mode & 0o777) == 0o755
            if mode != (0o755 if is_program else 0o644):
                report('MODES', '%s has the mode %04o, & should have %04o. Only a shell script the Engine distributes as a program may be executed' % (relative, mode, 0o755 if is_program else 0o644))
    if FAULTS:
        print('\n'.join('%6d  %s' % (FAULTS.count(check), check) for check in sorted(set(FAULTS))))
        print('%d finding(s).' % len(FAULTS))
        sys.exit(1)
    marked = sum(1 for name in present if name.startswith(('Resources/Kernel/', 'Resources/Engine/')) and name not in differing and read_bytes(os.path.join(engine, name)) != read_bytes(os.path.join(tree, name)))
    print('%d files of the kernel\'s & the Engine\'s are the Engine\'s but for the mark r. %d files differ by more or were added, & each is recorded.' % (marked, len((set(differing) | set(added)) - {own_record})))
    print('%d documents hold additions & every line of the Engine\'s.' % len(expected))
    print('Every check passed.')


main()
