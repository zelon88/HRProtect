#!/usr/bin/env python3
# / Adds an application's own part to the error catalogue the Engine's starter kit is distributed with.
# / Usage: adopt_error_descriptions.py <kit catalogue> <application tree> <header lines> <guard entries> <application block> <output>
# / An application adds to a document of the Engine's & takes nothing from it, so every line of the kit's catalogue is in what this writes,
# / in the kit's order, & the script stops if one is not.
# /   1. The application's lines are added to the end of ADDITIONAL INFORMATION in the header.
# /   2. Where a file of this tree raises an entry's number & the entry names none that does, that file is added to the entry's FILE list.
# /      What raises a number is decided by the tree's own documentation check, so this & the check cannot disagree.
# /   3. Each guard entry of the application's is added after the last entry of the same number, which keeps the numbers in order.
# /   4. The application's block is added in two parts. Its numbered entries, with the reservation that follows them, go before the first
# /      entry of the kit's that is numbered above them, so the catalogue stays in the order of its numbers, which the Engine's
# /      documentation check holds it to. Its warnings, which carry no number, go at the end. Until the Engine's v5.0.0 no entry of
# /      the kit's was numbered above an application's, & the whole block went at the end.
import importlib.util
import sys

# / The check is imported from the tree, & importing it must leave nothing behind in the tree.
sys.dont_write_bytecode = True
import os
import re

RULE = '-' * 160


def load_check(root):
    spec = importlib.util.spec_from_file_location('doccheck', os.path.join(root, 'Documentation', 'Build', 'hrconvert2-doccheck.py'))
    module = importlib.util.module_from_spec(spec)
    spec.loader.exec_module(module)
    return module


def entries(lines):
    for index, line in enumerate(lines):
        if line != 'ERROR MESSAGE':
            continue
        end = next(i for i in range(index + 1, len(lines)) if lines[i] == RULE)
        found = re.search(r'(<APPLICATION_NAME>|[A-Za-z0-9]+)-(\d+)[,:]', lines[index + 1])
        if found:
            yield index, end, int(found.group(2))


def is_subsequence(kept, whole):
    position = 0
    for line in whole:
        if position < len(kept) and line == kept[position]:
            position += 1
    return position == len(kept)


def main():
    kit, root, header_file, guard_file, block_file, output = sys.argv[1:7]
    read = lambda path: open(path, encoding='utf-8', newline='').read().rstrip('\n').split('\n')
    # / The kit's catalogue is read byte for byte, so its last line ends in what is written as it ends in the kit.
    kit_text = open(kit, encoding='utf-8', newline='').read()
    kit_lines = kit_text.rstrip('\n').split('\n')
    lines = list(kit_lines)
    check = load_check(root)
    raised, fatal = check.raised_errors(check.php_sources(root)[0], root)
    insertions = []
    # / 1. The header ends at the line that closes every header.
    insertions.append((lines.index('<3 Open-Source') - 1, read(header_file)))
    # / 2. A FILE list gains the files of this tree that raise the number, where it names none of them.
    files_added = 0
    last_of = {}
    for index, end, number in entries(lines):
        last_of[number] = end
        if 'FILE' not in lines[index:end]:
            continue
        position = lines.index('FILE', index) + 1
        stated = []
        while position < end and lines[position].strip():
            stated.append(lines[position].strip().lstrip('/'))
            position += 1
        actual = raised.get(number, set())
        if actual and not any(source.endswith(name) or name.endswith(source) for source in actual for name in stated):
            insertions.append((position, ['  ' + source for source in sorted(actual)]))
            files_added += len(actual)
    # / 3. A guard entry goes after the last entry of its number.
    guards = read(guard_file)
    guard_count = 0
    for index, end, number in entries(guards):
        block = guards[index - 1:end + 1]
        after = max(position for known, position in last_of.items() if known <= number)
        insertions.append((after + 1, ['', ''] + block))
        guard_count += 1
    # / 4. The application's block, its numbered entries apart from its warnings.
    block = read(block_file)
    first_warning = next((index for index, line in enumerate(block) if line.startswith('WARNINGS ') and index > 0 and block[index - 1] == RULE), len(block) + 1)
    numbered, warnings = block[:first_warning - 1], block[first_warning - 1:]
    while numbered and numbered[-1] == '':
        numbered.pop()
    own_numbers = [number for index, end, number in entries(numbered)]
    if numbered and not own_numbers:
        sys.exit('The application\'s block opens with something other than a numbered entry, so nothing was written.')
    if own_numbers:
        above = [index for index, end, number in entries(lines) if number > max(own_numbers)]
        if above:
            insertions.append((min(above) - 1, numbered + ['', '']))
        else:
            warnings = numbered + ['', ''] + warnings
    for position, added in sorted(insertions, key=lambda item: item[0], reverse=True):
        lines[position:position] = added
    while warnings and warnings[-1] == '':
        warnings.pop()
    if warnings:
        lines += ['', ''] + warnings
    if not is_subsequence(kit_lines, lines):
        sys.exit('A line of the kit\'s catalogue is missing from what was written, so nothing was written.')
    open(output, 'w', encoding='utf-8', newline='').write('\n'.join(lines) + '\n')
    print('%d lines of the kit kept, %d lines added. %d file(s) added to FILE lists, %d guard entries added.' % (len(kit_lines), len(lines) - len(kit_lines), files_added, guard_count))


main()
