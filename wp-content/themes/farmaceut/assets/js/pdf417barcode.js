/*! pdf417barcode 0.0.1
 * Author: Mohsen Alyafei
 * Date: 12 May 2024
 * Licence: MIT
 * Copyright (c) 2024 Mohsen Alyafei
 */
/*
 * pdf417barcode: PDF417 barcodes in plain JavaScript, with the standard's codeword table packed
 * into 3,600 bytes. One file, no dependencies. It runs in browsers, Node.js, Deno, and Web
 * Workers. The full guide is in README.md; this is a short reference.
 *
 *   PDF417Barcode.encode(input, options)          -> { rows, columns, errorLevel, codewords, matrix, width }
 *   PDF417Barcode.toSVG(input, options)           -> an SVG document (a string)
 *   PDF417Barcode.toCanvas(canvas, input, options) -> the canvas, drawn on
 *   PDF417Barcode.decodeMatrix(matrix)            -> { text, bytes, codewords, rows, columns, errorLevel }
 *   PDF417Barcode.table                           -> the codeword table (widths, modules, read, pack, ...)
 *
 * input: a string (any Unicode; text that is not ASCII is sent as UTF-8, marked with ECI 26),
 * or bytes (an array or Uint8Array of numbers 0 to 255).
 * options: errorLevel (0 to 8, or 'auto'), columns (1 to 30), rows (3 to 90), aspectRatio
 * (width to height, 3 by default), mode ('auto', 'text', 'numeric', or 'byte'), and for
 * drawing moduleWidth (2), rowHeight (3 modules), quietZone (2 modules), color, background,
 * and title.
 *
 * Copyright (c) 2024 Mohsen Alyafei. Released under the MIT licence (see LICENSE).
 * PDF417 is defined in ISO/IEC 15438 (https://www.iso.org/standard/65502.html), and the
 * codeword patterns are the standard's.
 */
(function (root, factory) {
  root.PDF417Barcode = factory();
})(typeof self !== 'undefined' ? self : this, function () {
  'use strict';

  // ---------------------------------------------------------------------------------------
  // The codeword table
  // ---------------------------------------------------------------------------------------

  const PACKED =
    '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';

  const CLUSTERS = [0, 3, 6];            // the three clusters; row r uses cluster (r % 3) * 3
  const PLACE_BITS = [11, 10, 10];       // bits a place takes in PACKED, for each cluster
  const PLACE_COUNTS = [1484, 1002, 1002]; // candidate patterns in each cluster
  const WORDS = 929;                     // codewords 0 to 928
  const BASE64 = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789+/';
  const SIGNS = [1, 0, -1, 0, 1, 0, -1, 0]; // how each width counts in the cluster rule

  function mod9(value) { return (value % 9 + 9) % 9; }

  /** The cluster of 8 widths, by the standard's rule: (w1 - w3 + w5 - w7) mod 9. */
  function clusterOf(pattern) { return mod9(pattern[0] - pattern[2] + pattern[4] - pattern[6]); }

  // WAYS[position][remaining][running]: how many ways the widths from `position` on can add
  // up to `remaining` modules and bring the cluster rule's running value to each cluster.
  // Filled once: 9 × 18 × 9 entries of 3 counts.
  let WAYS = null;
  function ways() {
    if (WAYS) return WAYS;
    WAYS = [];
    for (let position = 8; position >= 0; position--) {
      WAYS[position] = [];
      for (let remaining = 0; remaining <= 17; remaining++) {
        WAYS[position][remaining] = [];
        for (let running = 0; running < 9; running++) {
          if (position === 8) {               // all 8 widths placed
            WAYS[position][remaining][running] = remaining === 0
              ? [running === 0 ? 1 : 0, running === 3 ? 1 : 0, running === 6 ? 1 : 0]
              : [0, 0, 0];
            continue;
          }
          const counts = [0, 0, 0];
          for (let width = 1; width <= 6 && width <= remaining; width++) {
            const after = WAYS[position + 1][remaining - width][mod9(running + SIGNS[position] * width)];
            counts[0] += after[0]; counts[1] += after[1]; counts[2] += after[2];
          }
          WAYS[position][remaining][running] = counts;
        }
      }
    }
    return WAYS;
  }

  /** The place of 8 widths among their cluster's candidates, worked out by counting the
   *  candidates that come before them; -1 if they are not a pattern. */
  function placeOf(pattern) {
    if (!pattern || pattern.length !== 8) return -1;
    const table = ways();
    const clusterNumber = CLUSTERS.indexOf(clusterOf(pattern)); // 0, 1, or 2
    if (clusterNumber < 0) return -1;
    let remaining = 17, running = 0, place = 0;
    for (let position = 0; position < 8; position++) {
      const width = pattern[position];
      if (!(width >= 1 && width <= 6) || width % 1 || width > remaining) return -1;
      for (let smaller = 1; smaller < width; smaller++) {   // the candidates with a smaller width here
        place += table[position + 1][remaining - smaller][mod9(running + SIGNS[position] * smaller)][clusterNumber];
      }
      remaining -= width;
      running = mod9(running + SIGNS[position] * width);
    }
    return remaining === 0 ? place : -1;
  }

  /** The widths of a cluster's candidate at a place: the counting of placeOf, backwards. */
  function widthsAt(clusterNumber, place) {
    const table = ways(), pattern = [];
    let remaining = 17, running = 0, left = place;
    for (let position = 0; position < 8; position++) {
      let width = 1;
      for (; width <= 6; width++) {
        const count = width <= remaining
          ? table[position + 1][remaining - width][mod9(running + SIGNS[position] * width)][clusterNumber]
          : 0;
        if (left < count) break;
        left -= count;
      }
      pattern.push(width);
      remaining -= width;
      running = mod9(running + SIGNS[position] * width);
    }
    return pattern;
  }

  // The unpacked table, made on first use:
  //   MODULES[clusterNumber][codeword]  the 17 modules as a number, bit 16 the first (1 is a bar)
  //   WIDTHS[(clusterNumber * 929 + codeword) * 8 + i]  the same pattern as 8 widths
  //   CODEWORD_AT[clusterNumber][place]  the codeword at a place, -1 for none
  //   PATTERN_CODEWORD: 17-module number -> clusterNumber * 929 + codeword (made on first read)
  let MODULES = null, WIDTHS = null, CODEWORD_AT = null, PATTERN_CODEWORD = null;
  function unpack() {
    if (MODULES) return;
    const sixBits = new Int8Array(128).fill(-1); // character code -> its 6-bit value
    for (let value = 0; value < 64; value++) sixBits[BASE64.charCodeAt(value)] = value;
    const bytes = [];
    let buffer = 0, buffered = 0;                 // bits waiting, and how many
    for (let index = 0; index < PACKED.length; index++) {
      const code = PACKED.charCodeAt(index), value = code < 128 ? sixBits[code] : -1;
      if (value < 0) continue;                    // '=' padding
      buffer = ((buffer << 6) | value) & 0xffff;  // only the low 14 bits are ever needed
      buffered += 6;
      if (buffered >= 8) { buffered -= 8; bytes.push((buffer >> buffered) & 255); }
    }
    let bitPosition = 0;
    const readBits = function (count) {            // the next `count` bits, lowest first
      let value = 0;
      for (let bit = 0; bit < count; bit++, bitPosition++) {
        if ((bytes[bitPosition >> 3] >> (bitPosition & 7)) & 1) value |= 1 << bit;
      }
      return value;
    };
    MODULES = []; CODEWORD_AT = [];
    WIDTHS = new Uint8Array(3 * WORDS * 8);
    for (let clusterNumber = 0; clusterNumber < 3; clusterNumber++) {
      MODULES[clusterNumber] = new Uint32Array(WORDS);
      CODEWORD_AT[clusterNumber] = new Int16Array(PLACE_COUNTS[clusterNumber]).fill(-1);
      for (let codeword = 0; codeword < WORDS; codeword++) {
        const place = readBits(PLACE_BITS[clusterNumber]), pattern = widthsAt(clusterNumber, place);
        let moduleBits = 0, bar = 1;
        for (let element = 0; element < 8; element++, bar ^= 1) {
          WIDTHS[(clusterNumber * WORDS + codeword) * 8 + element] = pattern[element];
          for (let step = 0; step < pattern[element]; step++) moduleBits = (moduleBits << 1) | bar;
        }
        MODULES[clusterNumber][codeword] = moduleBits;
        CODEWORD_AT[clusterNumber][place] = codeword;
      }
    }
  }

  /** The lookup from a 17-module pattern to its cluster and codeword, for reading. */
  function patternCodewords() {
    if (PATTERN_CODEWORD) return PATTERN_CODEWORD;
    unpack();
    PATTERN_CODEWORD = new Map();
    for (let clusterNumber = 0; clusterNumber < 3; clusterNumber++) {
      for (let codeword = 0; codeword < WORDS; codeword++) PATTERN_CODEWORD.set(MODULES[clusterNumber][codeword], clusterNumber * WORDS + codeword);
    }
    return PATTERN_CODEWORD;
  }

  function clusterIndex(cluster) {
    const clusterNumber = CLUSTERS.indexOf(cluster);
    if (clusterNumber < 0) throw new Error('PDF417: the cluster is 0, 3, or 6');
    return clusterNumber;
  }

  function checkCodeword(codeword) {
    if (!(codeword >= 0 && codeword < WORDS) || codeword % 1) throw new Error('PDF417: a codeword is 0 to 928');
  }

  /** A codeword's pattern in a cluster: 17 modules as a number, bit 16 the first (1 is a bar). */
  function modules(codeword, cluster) {
    unpack();
    checkCodeword(codeword);
    return MODULES[clusterIndex(cluster)][codeword];
  }

  /** A codeword's pattern in a cluster as its 8 widths, bar first. */
  function widths(codeword, cluster) {
    unpack();
    checkCodeword(codeword);
    const start = (clusterIndex(cluster) * WORDS + codeword) * 8;
    return Array.prototype.slice.call(WIDTHS, start, start + 8);
  }

  /** The codeword 8 widths stand for, and their cluster: { codeword, cluster }, or null if they
   *  are not one of the standard's patterns. */
  function read(pattern) {
    unpack();
    const place = placeOf(pattern);
    if (place < 0) return null;
    const cluster = clusterOf(pattern), codeword = CODEWORD_AT[CLUSTERS.indexOf(cluster)][place];
    return codeword < 0 ? null : { codeword: codeword, cluster: cluster };
  }

  /** Packs a readable table (for each cluster, 929 patterns as 8-digit width strings, such as
   *  '31111136') into the form kept above; for checking and publishing the table. */
  function pack(table) {
    const bits = [];
    CLUSTERS.forEach(function (cluster, clusterNumber) {
      table[cluster].forEach(function (text) {
        const place = placeOf(String(text).split('').map(Number));
        if (place < 0) throw new Error('PDF417: not a pattern: ' + text);
        for (let bit = 0; bit < PLACE_BITS[clusterNumber]; bit++) bits.push((place >> bit) & 1);
      });
    });
    const bytes = [];
    for (let index = 0; index < bits.length; index++) {
      bytes[index >> 3] = (bytes[index >> 3] || 0) | (bits[index] << (index & 7));
    }
    let packed = '';
    for (let index = 0; index < bytes.length; index += 3) {
      const triple = (bytes[index] << 16) | ((bytes[index + 1] || 0) << 8) | (bytes[index + 2] || 0);
      packed += BASE64[(triple >> 18) & 63] + BASE64[(triple >> 12) & 63] +
        (index + 1 < bytes.length ? BASE64[(triple >> 6) & 63] : '=') +
        (index + 2 < bytes.length ? BASE64[triple & 63] : '=');
    }
    return packed;
  }

  // ---------------------------------------------------------------------------------------
  // Making a symbol
  // ---------------------------------------------------------------------------------------

  const LATCH_TEXT = 900, LATCH_BYTE = 901, LATCH_NUMERIC = 902, LATCH_BYTE6 = 924, ECI = 927, PAD = 900;
  const ECI_UTF8 = 26;                   // ECI 000026: the bytes that follow are UTF-8
  const MAX_CODEWORDS = 928;             // in a symbol, error correction included
  const START = [8, 1, 1, 1, 1, 1, 1, 3], STOP = [7, 1, 1, 3, 1, 1, 1, 2, 1];

  /** Widths, bar first, as modules (1 is a bar). */
  function widthsToModules(pattern) {
    const result = [];
    pattern.forEach(function (width, element) { for (let step = 0; step < width; step++) result.push(element % 2 ? 0 : 1); });
    return result;
  }
  const START_MODULES = widthsToModules(START); // 17 modules
  const STOP_MODULES = widthsToModules(STOP);   // 18 modules

  // Text compaction: four sub-modes of 30 values each (ISO/IEC 15438, 5.4.1).
  const ALPHA = 0, LOWER = 1, MIXED = 2, PUNCT = 3;
  const MIXED_CHARS = '0123456789&\r\t,:#-.$/+%*=^';               // values 0 to 24
  const PUNCT_CHARS = ';<>@[\\]_`~!\r\t,:\n-.$/"|*()?{}\'';          // values 0 to 28
  const MIXED_VALUE = new Int8Array(128).fill(-1), PUNCT_VALUE = new Int8Array(128).fill(-1);
  for (let value = 0; value < MIXED_CHARS.length; value++) MIXED_VALUE[MIXED_CHARS.charCodeAt(value)] = value;
  for (let value = 0; value < PUNCT_CHARS.length; value++) PUNCT_VALUE[PUNCT_CHARS.charCodeAt(value)] = value;
  const SPACE = 32;

  // The character tests take character codes.
  function isText(code) { return (code >= 32 && code <= 126) || code === 9 || code === 10 || code === 13; }
  function inAlpha(code) { return (code >= 65 && code <= 90) || code === SPACE; }
  function inLower(code) { return (code >= 97 && code <= 122) || code === SPACE; }
  function inMixed(code) { return code === SPACE || (code < 128 && MIXED_VALUE[code] >= 0); }
  function inPunct(code) { return code < 128 && PUNCT_VALUE[code] >= 0; }
  function valueIn(subMode, code) {
    if (subMode === ALPHA) return code === SPACE ? 26 : code - 65;
    if (subMode === LOWER) return code === SPACE ? 26 : code - 97;
    if (subMode === MIXED) return code === SPACE ? 26 : MIXED_VALUE[code];
    return PUNCT_VALUE[code];
  }
  function fits(subMode, code) {
    if (subMode === ALPHA) return inAlpha(code);
    if (subMode === LOWER) return inLower(code);
    if (subMode === MIXED) return inMixed(code);
    return inPunct(code);
  }

  /** Text compaction of a run of text characters into codewords (two values a codeword).
   *  The switch values: in Alpha, 27 latches to Lower, 28 to Mixed, and 29 shifts to Punct;
   *  in Lower, 27 shifts to Alpha, 28 latches to Mixed, and 29 shifts to Punct; in Mixed,
   *  25 latches to Punct, 27 to Lower, 28 to Alpha, and 29 shifts to Punct; in Punct, 29
   *  latches to Alpha. */
  function textCodewords(text) {
    const values = [];
    let subMode = ALPHA;
    for (let index = 0; index < text.length; index++) {
      const code = text.charCodeAt(index);
      const nextCode = index + 1 < text.length ? text.charCodeAt(index + 1) : -1; // -1 at the end
      if (fits(subMode, code)) { values.push(valueIn(subMode, code)); continue; }
      if (subMode === ALPHA) {
        if (inLower(code)) { values.push(27); subMode = LOWER; }
        else if (inMixed(code)) { values.push(28); subMode = MIXED; }
        else if (nextCode >= 0 && inPunct(nextCode) && !inAlpha(nextCode)) { values.push(28, 25); subMode = PUNCT; } // via Mixed
        else { values.push(29, valueIn(PUNCT, code)); continue; }                                                 // one punctuation mark
      } else if (subMode === LOWER) {
        if (inAlpha(code)) {
          if (nextCode >= 0 && inAlpha(nextCode) && nextCode !== SPACE) { values.push(28, 28); subMode = ALPHA; } // via Mixed
          else { values.push(27, valueIn(ALPHA, code)); continue; }                                             // one capital
        } else if (inMixed(code)) { values.push(28); subMode = MIXED; }
        else if (nextCode >= 0 && inPunct(nextCode) && !inLower(nextCode)) { values.push(28, 25); subMode = PUNCT; }
        else { values.push(29, valueIn(PUNCT, code)); continue; }
      } else if (subMode === MIXED) {
        if (inAlpha(code)) { values.push(28); subMode = ALPHA; }
        else if (inLower(code)) { values.push(27); subMode = LOWER; }
        else if (nextCode >= 0 && inPunct(nextCode) && !inMixed(nextCode)) { values.push(25); subMode = PUNCT; }
        else { values.push(29, valueIn(PUNCT, code)); continue; }
      } else {
        values.push(29); subMode = ALPHA; index--; continue; // back to Alpha, and look at this character again
      }
      values.push(valueIn(subMode, code));
    }
    if (values.length % 2) values.push(29);                  // a filler to make the last pair
    const result = [];
    for (let index = 0; index < values.length; index += 2) result.push(values[index] * 30 + values[index + 1]);
    return result;
  }

  /** A number held as digits in one base (highest first) in another base, by repeated long
   *  division in place; each division gives the next lowest digit. */
  function rebase(digits, fromBase, toBase) {
    const number = digits.slice(), lowestFirst = [];
    let first = 0;                                            // number[first] is the highest digit left
    while (first < number.length && number[first] === 0) first++;
    while (first < number.length) {
      let remainder = 0;
      for (let index = first; index < number.length; index++) {
        const current = remainder * fromBase + number[index];
        number[index] = Math.floor(current / toBase);
        remainder = current - number[index] * toBase;
      }
      lowestFirst.push(remainder);
      while (first < number.length && number[first] === 0) first++;
    }
    return lowestFirst.length ? lowestFirst.reverse() : [0];
  }

  const MILLION = 1000000;                // numbers are converted six decimal digits at a time

  /** Numeric compaction: groups of up to 44 digits, each with a leading 1, in base 900. */
  function numericCodewords(digitText, result) {
    for (let start = 0; start < digitText.length; start += 44) {
      const group = '1' + digitText.slice(start, start + 44);
      const limbs = [];                                       // the group in base 1,000,000, highest first
      let start6 = group.length % 6 || 6;                     // the first limb takes the odd digits
      limbs.push(+group.slice(0, start6));
      for (; start6 < group.length; start6 += 6) limbs.push(+group.slice(start6, start6 + 6));
      const codewords = rebase(limbs, MILLION, 900);
      for (let index = 0; index < codewords.length; index++) result.push(codewords[index]);
    }
    return result;
  }

  /** A numeric group's codewords back to its digits (without the leading 1). */
  function numericDigits(codewords) {
    const limbs = rebase(codewords, 900, MILLION);
    let text = String(limbs[0]);
    for (let index = 1; index < limbs.length; index++) text += String(limbs[index]).padStart(6, '0');
    if (text[0] !== '1') throw new Error('pdf417barcode: a numeric group without its leading 1');
    return text.slice(1);
  }

  /** Byte compaction: 6 bytes in 5 codewords (a 48-bit number in base 900, exact in a
   *  JavaScript number), and any bytes left over one a codeword. */
  function byteCodewords(bytes, result) {
    let index = 0;
    for (; index + 6 <= bytes.length; index += 6) {
      let value = 0;
      for (let offset = 0; offset < 6; offset++) value = value * 256 + bytes[index + offset];
      const group = [0, 0, 0, 0, 0];
      for (let digit = 4; digit >= 0; digit--) { group[digit] = value % 900; value = Math.floor(value / 900); }
      result.push(group[0], group[1], group[2], group[3], group[4]);
    }
    for (; index < bytes.length; index++) result.push(bytes[index]);
    return result;
  }

  /** A string as UTF-8 bytes; a lone surrogate becomes U+FFFD, as TextEncoder does. */
  function utf8(text) {
    const result = [];
    for (let index = 0; index < text.length; index++) {
      let code = text.charCodeAt(index);
      if (code >= 0xd800 && code < 0xe000) {
        const low = text.charCodeAt(index + 1);
        if (code < 0xdc00 && low >= 0xdc00 && low < 0xe000) { code = 0x10000 + ((code - 0xd800) << 10) + (low - 0xdc00); index++; }
        else code = 0xfffd;                                   // a lone surrogate
      }
      if (code < 0x80) result.push(code);
      else if (code < 0x800) result.push(0xc0 | (code >> 6), 0x80 | (code & 63));
      else if (code < 0x10000) result.push(0xe0 | (code >> 12), 0x80 | ((code >> 6) & 63), 0x80 | (code & 63));
      else result.push(0xf0 | (code >> 18), 0x80 | ((code >> 12) & 63), 0x80 | ((code >> 6) & 63), 0x80 | (code & 63));
    }
    return result;
  }

  let SCAN_DIGITS = new Int32Array(1024), SCAN_TEXT = new Uint8Array(1024); // reused, grown if needed

  /** The data codewords for a text or bytes: the input split into runs of digits (13 or more),
   *  runs of text characters (5 or more, or the whole input), and bytes for the rest. */
  function dataCodewords(input, mode) {
    const result = [];
    let currentMode = 'text';                                 // a symbol starts in text compaction
    const latch = function (newMode, byteCount) {
      if (newMode === 'text') { if (currentMode !== 'text') result.push(LATCH_TEXT); }
      else if (newMode === 'numeric') result.push(LATCH_NUMERIC);
      else result.push(byteCount % 6 === 0 ? LATCH_BYTE6 : LATCH_BYTE);
      currentMode = newMode;
    };
    if (typeof input !== 'string') {
      const bytes = Array.prototype.slice.call(input);
      for (let index = 0; index < bytes.length; index++) {
        const value = bytes[index];
        if (!(value >= 0 && value <= 255) || value % 1) throw new Error('pdf417barcode: bytes are whole numbers from 0 to 255');
      }
      latch('byte', bytes.length);
      return byteCodewords(bytes, result);
    }
    const ascii = !/[^\x00-\x7f]/.test(input);
    if (!ascii) result.push(ECI, ECI_UTF8);
    if (mode === 'byte') {
      const bytes = utf8(input);
      latch('byte', bytes.length);
      return byteCodewords(bytes, result);
    }
    if (mode === 'numeric') {
      if (!/^[0-9]+$/.test(input)) throw new Error('pdf417barcode: numeric mode takes digits only');
      latch('numeric');
      return numericCodewords(input, result);
    }
    if (mode === 'text') {
      for (let index = 0; index < input.length; index++) {
        if (!isText(input.charCodeAt(index))) throw new Error('pdf417barcode: text mode takes printable ASCII, tab, CR, and LF only');
      }
      return result.concat(textCodewords(input));
    }
    if (mode !== 'auto') throw new Error('pdf417barcode: mode is "auto", "text", "numeric", or "byte"');

    // Automatic: worked out once for every position, from the end backwards.
    const length = input.length;
    if (SCAN_DIGITS.length <= length) { SCAN_DIGITS = new Int32Array(length * 2 + 1); SCAN_TEXT = new Uint8Array(length * 2 + 1); }
    const digitRun = SCAN_DIGITS;                             // digits starting at each position
    const textAt = SCAN_TEXT;                                 // 1 if a text character is there
    digitRun[length] = 0;
    for (let index = length - 1; index >= 0; index--) {
      const code = input.charCodeAt(index);
      textAt[index] = isText(code) ? 1 : 0;
      digitRun[index] = code >= 48 && code <= 57 ? digitRun[index + 1] + 1 : 0;
    }
    const textHere = function (index) { return textAt[index] === 1 && digitRun[index] < 13; }; // text, not a numeric run
    let position = 0;
    while (position < length) {
      const digits = digitRun[position];
      if (digits >= 13) {                                     // a run of 13 or more digits
        latch('numeric');
        numericCodewords(input.slice(position, position + digits), result);
        position += digits;
        continue;
      }
      let end = position;
      while (end < length && textHere(end)) end++;
      const textLength = end - position;
      if (textLength >= 5 || (textLength > 0 && end === length && (position === 0 || currentMode === 'text'))) {
        latch('text');
        const codewords = textCodewords(input.slice(position, end));
        for (let index = 0; index < codewords.length; index++) result.push(codewords[index]);
        position = end;
        continue;
      }
      // Bytes: until a run of 5 text characters or 13 digits starts.
      end = position;
      while (end < length) {
        let probe = end;
        while (probe < length && textHere(probe) && probe - end < 5) probe++;
        if (probe - end >= 5 || digitRun[end] >= 13) break;
        end++;
      }
      if (end === position) end = position + 1;
      const bytes = utf8(input.slice(position, end));
      latch('byte', bytes.length);
      byteCodewords(bytes, result);
      position = end;
    }
    return result;
  }

  // Reed-Solomon over the integers modulo 929, generator (x - 3)(x - 9)...(x - 3^count).
  const GENERATORS = {};
  function generator(count) {
    if (GENERATORS[count]) return GENERATORS[count];
    let coefficients = [1], root = 1;                         // coefficients[power] goes with x^power
    for (let factor = 1; factor <= count; factor++) {
      root = (root * 3) % 929;
      const next = new Array(coefficients.length + 1);
      for (let power = 0; power < next.length; power++) {     // next = coefficients × (x - root)
        const shifted = power > 0 ? coefficients[power - 1] : 0, scaled = power < coefficients.length ? coefficients[power] * root : 0;
        next[power] = ((shifted - scaled) % 929 + 929) % 929;
      }
      coefficients = next;
    }
    // Kept negated (929 - c), so the division below adds instead of subtracting.
    GENERATORS[count] = Int32Array.from(coefficients, function (value) { return (929 - value) % 929; });
    return GENERATORS[count];
  }

  /** The error correction codewords for the data codewords (ISO/IEC 15438, Annex A): the
   *  remainder of dividing the data by the generator. Reads data[0] to data[dataLength - 1].
   *  The remainder is not reduced modulo 929 inside the loop: an entry holds at most `count`
   *  (512) products of two numbers below 929, under 441 million, so it fits in an Int32Array;
   *  only the value fed back, and the result, are reduced. */
  const EC_VALUES = new Int32Array(MAX_CODEWORDS), EC_REMAINDER = new Int32Array(512); // made once, reused
  function ecCodewords(data, count, dataLength) {
    const negated = generator(count), remainder = EC_REMAINDER, values = EC_VALUES;
    remainder.fill(0, 0, count);
    for (let index = 0; index < dataLength; index++) values[index] = data[index]; // typed, so the loop below stays fast
    for (let index = 0; index < dataLength; index++) {
      const feedback = (values[index] + remainder[count - 1]) % 929;
      for (let term = count - 1; term >= 1; term--) remainder[term] = remainder[term - 1] + feedback * negated[term];
      remainder[0] = feedback * negated[0];
    }
    const result = new Array(count);
    for (let term = count - 1; term >= 0; term--) {
      const value = remainder[term] % 929;
      result[count - 1 - term] = value ? 929 - value : 0;    // the codewords are the remainder negated
    }
    return result;
  }

  function checkWhole(value, lowest, highest, message) {
    if (value != null && !(value >= lowest && value <= highest && value % 1 === 0)) throw new Error('pdf417barcode: ' + message);
  }
  function checkPositive(value, name, allowZero) {
    if (value == null) return;
    if (!(allowZero ? value >= 0 : value > 0) || value === Infinity) {
      throw new Error('pdf417barcode: ' + name + ' is a number ' + (allowZero ? 'of 0 or more' : 'above 0'));
    }
  }

  // The row indicators (ISO/IEC 15438, 5.3.1): rows, columns, and error level, a third each row.
  function rowIndicators(rowIndex, rows, columns, level) {
    const clusterRow = rowIndex % 3, base = 30 * Math.floor(rowIndex / 3);
    const rowsPart = Math.floor((rows - 1) / 3), levelPart = level * 3 + (rows - 1) % 3, columnsPart = columns - 1;
    if (clusterRow === 0) return [base + rowsPart, base + columnsPart];
    if (clusterRow === 1) return [base + levelPart, base + rowsPart];
    return [base + columnsPart, base + levelPart];
  }

  /** The standard's recommended error level for a number of data codewords. */
  function recommendedLevel(dataCount) {
    return dataCount <= 40 ? 2 : dataCount <= 160 ? 3 : dataCount <= 320 ? 4 : dataCount <= 863 ? 5 : 6;
  }

  /** Writes a codeword's 17 modules into a row from `at` on; returns the next position. */
  function putCodeword(row, at, moduleBits) {
    for (let bit = 16; bit >= 0; bit--) row[at++] = (moduleBits >> bit) & 1;
    return at;
  }

  /**
   * Makes a PDF417 symbol. See the description at the top of this file.
   */
  function encode(input, options) {
    options = options || {};
    if (input == null || typeof input.length !== 'number' || !input.length) throw new Error('pdf417barcode: nothing to encode');
    checkWhole(options.columns, 1, 30, 'columns is a whole number from 1 to 30');
    checkWhole(options.rows, 3, 90, 'rows is a whole number from 3 to 90');
    checkPositive(options.aspectRatio, 'aspectRatio');
    checkPositive(options.rowHeight, 'rowHeight');
    const data = dataCodewords(input, options.mode || 'auto');
    const dataCount = data.length + 1;                        // the length codeword and the data
    const auto = options.errorLevel == null || options.errorLevel === 'auto';
    let level = auto ? recommendedLevel(dataCount) : options.errorLevel;
    while (auto && level > 0 && dataCount + (1 << (level + 1)) > MAX_CODEWORDS) level--; // the most that still fits
    if (!(level >= 0 && level <= 8) || level % 1) throw new Error('pdf417barcode: errorLevel is 0 to 8, or "auto"');
    const ecCount = 1 << (level + 1), total = dataCount + ecCount;
    if (total > MAX_CODEWORDS) {
      throw new Error('pdf417barcode: too much to encode (' + total + ' codewords; at most 928 with the error correction)');
    }

    // The shape: the columns (and rows) closest to the aspect ratio asked for.
    const ratio = options.aspectRatio || 3, rowHeight = options.rowHeight || 3;
    let best = null;
    for (let columns = 1; columns <= 30; columns++) {
      if (options.columns != null && columns !== options.columns) continue;
      const rows = options.rows != null ? options.rows : Math.max(3, Math.ceil(total / columns));
      if (rows < 3 || rows > 90 || rows * columns < total || rows * columns > MAX_CODEWORDS) continue;
      const shape = (17 * columns + 69) / (rows * rowHeight), score = Math.abs(Math.log(shape / ratio));
      if (!best || score < best.score) best = { columns: columns, rows: rows, score: score };
    }
    if (!best) {
      throw new Error('pdf417barcode: no symbol of 3 to 90 rows and 1 to 30 columns holds ' + total + ' codewords' +
        (options.columns || options.rows ? ' with the rows or columns asked for' : ''));
    }
    const columns = best.columns, rows = best.rows, padCount = rows * columns - total;

    // The codewords: length, data, padding, then error correction.
    const words = [dataCount + padCount];
    for (let index = 0; index < data.length; index++) words.push(data[index]);
    for (let index = 0; index < padCount; index++) words.push(PAD);
    const ec = ecCodewords(words, ecCount, words.length);
    for (let index = 0; index < ec.length; index++) words.push(ec[index]);

    // The rows: start, left indicator, the data columns, right indicator, stop.
    unpack();
    const width = 17 * columns + 69, matrix = new Array(rows);
    for (let rowIndex = 0; rowIndex < rows; rowIndex++) {
      const table = MODULES[rowIndex % 3], indicators = rowIndicators(rowIndex, rows, columns, level);
      const row = new Array(width);
      for (let index = 0; index < 17; index++) row[index] = START_MODULES[index];
      let at = putCodeword(row, 17, table[indicators[0]]);
      for (let column = 0; column < columns; column++) at = putCodeword(row, at, table[words[rowIndex * columns + column]]);
      at = putCodeword(row, at, table[indicators[1]]);
      for (let index = 0; index < 18; index++) row[at + index] = STOP_MODULES[index];
      matrix[rowIndex] = row;
    }
    return { rows: rows, columns: columns, errorLevel: level, codewords: words, matrix: matrix, width: width };
  }

  // ---------------------------------------------------------------------------------------
  // Drawing a symbol
  // ---------------------------------------------------------------------------------------

  function drawing(input, options) {
    options = options || {};
    checkPositive(options.moduleWidth, 'moduleWidth');
    checkPositive(options.rowHeight, 'rowHeight');
    checkPositive(options.quietZone, 'quietZone', true);
    const symbol = input && input.matrix ? input : encode(input, options);
    const moduleWidth = options.moduleWidth || 2;
    return {
      symbol: symbol,
      moduleWidth: moduleWidth,                                       // in pixels
      rowPixels: moduleWidth * (options.rowHeight || 3),              // a row's height in pixels
      margin: (options.quietZone == null ? 2 : options.quietZone) * moduleWidth, // in pixels
      foreground: options.color || '#000',
      background: options.background === undefined ? '#fff' : options.background
    };
  }

  /** Calls draw(left, top, width, height) for each run of bars in each row, in pixels. */
  function eachBar(plan, draw) {
    const symbol = plan.symbol;
    for (let rowIndex = 0; rowIndex < symbol.rows; rowIndex++) {
      const row = symbol.matrix[rowIndex], top = plan.margin + rowIndex * plan.rowPixels;
      for (let start = 0; start < row.length; start++) {
        if (!row[start]) continue;
        let end = start;
        while (end < row.length && row[end]) end++;
        draw(plan.margin + start * plan.moduleWidth, top, (end - start) * plan.moduleWidth, plan.rowPixels);
        start = end;                                          // row[end] is a space (or the end)
      }
    }
  }

  function escapeXml(text) {
    return String(text).replace(/[&<>"]/g, function (character) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[character];
    });
  }

  /** The symbol as an SVG document (a string). */
  function toSVG(input, options) {
    const plan = drawing(input, options), symbol = plan.symbol;
    const width = symbol.width * plan.moduleWidth + 2 * plan.margin, height = symbol.rows * plan.rowPixels + 2 * plan.margin;
    const path = [], down = 'v' + plan.rowPixels + 'h-';    // the same for every bar
    let rowTop = -1, top = '';
    eachBar(plan, function (left, barTop, barWidth) {
      if (barTop !== rowTop) { rowTop = barTop; top = ' ' + barTop + 'h'; } // made once a row
      const across = '' + barWidth;
      path.push('M' + left + top + across + down + across + 'z');
    });
    return '<svg xmlns="http://www.w3.org/2000/svg" width="' + width + '" height="' + height +
      '" viewBox="0 0 ' + width + ' ' + height + '" shape-rendering="crispEdges">' +
      (options && options.title ? '<title>' + escapeXml(options.title) + '</title>' : '') +
      (plan.background ? '<rect width="100%" height="100%" fill="' + escapeXml(plan.background) + '"/>' : '') +
      '<path fill="' + escapeXml(plan.foreground) + '" d="' + path.join('') + '"/></svg>';
  }

  /** Draws the symbol on a canvas (made the right size), and returns the canvas. */
  function toCanvas(canvas, input, options) {
    const plan = drawing(input, options), symbol = plan.symbol;
    canvas.width = symbol.width * plan.moduleWidth + 2 * plan.margin;
    canvas.height = symbol.rows * plan.rowPixels + 2 * plan.margin;
    const context = canvas.getContext('2d');
    if (plan.background) { context.fillStyle = plan.background; context.fillRect(0, 0, canvas.width, canvas.height); }
    else context.clearRect(0, 0, canvas.width, canvas.height);
    context.fillStyle = plan.foreground;
    eachBar(plan, function (left, top, barWidth, barHeight) { context.fillRect(left, top, barWidth, barHeight); });
    return canvas;
  }

  // ---------------------------------------------------------------------------------------
  // Reading a clean symbol back (from its matrix of modules)
  // ---------------------------------------------------------------------------------------

  /** UTF-8 bytes as a string; a cut-off or bad sequence becomes U+FFFD. */
  function utf8Text(bytes) {
    let text = '', index = 0;
    while (index < bytes.length) {
      let code = bytes[index++];
      const following = code >= 0xf8 ? -1 : code >= 0xf0 ? 3 : code >= 0xe0 ? 2 : code >= 0xc0 ? 1 : code >= 0x80 ? -1 : 0;
      if (following < 0 || index + following > bytes.length) { text += '�'; continue; }
      code &= [0x7f, 31, 15, 7][following];                   // the lead byte's own bits
      for (let step = 0; step < following; step++) {
        if ((bytes[index] & 0xc0) !== 0x80) { code = -1; break; } // not a continuation byte
        code = (code << 6) | (bytes[index++] & 63);
      }
      text += code < 0 || code > 0x10ffff || (code >= 0xd800 && code < 0xe000) ? '�' : String.fromCodePoint(code);
    }
    return text;
  }

  /** Text compaction values back to character codes, added to `result`. */
  function textValues(values, result) {
    let subMode = ALPHA, shift = -1;                          // shift: a sub-mode for one value
    for (let index = 0; index < values.length; index++) {
      const value = values[index], active = shift >= 0 ? shift : subMode;
      shift = -1;
      if (active === ALPHA || active === LOWER) {
        if (value < 26) result.push((active === ALPHA ? 65 : 97) + value);
        else if (value === 26) result.push(SPACE);
        else if (value === 27) { if (active === ALPHA) subMode = LOWER; else shift = ALPHA; }
        else if (value === 28) subMode = MIXED;
        else shift = PUNCT;
      } else if (active === MIXED) {
        if (value < 25) result.push(MIXED_CHARS.charCodeAt(value));
        else if (value === 25) subMode = PUNCT;
        else if (value === 26) result.push(SPACE);
        else if (value === 27) subMode = LOWER;
        else if (value === 28) subMode = ALPHA;
        else shift = PUNCT;
      } else {
        if (value < 29) result.push(PUNCT_CHARS.charCodeAt(value));
        else subMode = ALPHA;
      }
    }
  }

  /** The codewords' meaning: { text, bytes } (ISO/IEC 15438, 5.4). */
  function decompact(words) {
    const bytes = [];
    let index = 0, mode = 'text', isUtf8 = false;
    while (index < words.length) {
      const codeword = words[index];
      if (codeword === LATCH_TEXT) { mode = 'text'; index++; }
      else if (codeword === LATCH_BYTE || codeword === LATCH_BYTE6) { mode = codeword === LATCH_BYTE6 ? 'byte6' : 'byte'; index++; }
      else if (codeword === LATCH_NUMERIC) { mode = 'numeric'; index++; }
      else if (codeword === ECI) {
        if (!(words[index + 1] < 900)) throw new Error('pdf417barcode: an ECI codeword without its number');
        isUtf8 = words[index + 1] === ECI_UTF8;               // each ECI sets the character set from there on
        index += 2;
      }
      else if (codeword > 900) throw new Error('pdf417barcode: codeword ' + codeword + ' is not read by this library');
      const start = index;                                    // the segment: codewords up to the next latch
      while (index < words.length && words[index] < 900) index++;
      const end = index;
      if (mode === 'text') {
        const values = [];
        for (let at = start; at < end; at++) values.push(Math.floor(words[at] / 30), words[at] % 30);
        textValues(values, bytes);
      } else if (mode === 'numeric') {
        for (let at = start; at < end; at += 15) {             // 15 codewords for each group of 44 digits
          const digits = numericDigits(words.slice(at, Math.min(at + 15, end)));
          for (let digit = 0; digit < digits.length; digit++) bytes.push(digits.charCodeAt(digit));
        }
      } else {
        // 924: every 5 codewords are 6 bytes. 901: the same, but the last group of up to
        // 5 codewords is one byte a codeword.
        const length = end - start, groups = mode === 'byte6' ? Math.floor(length / 5) : Math.floor((length - 1) / 5);
        let at = start;
        for (let group = 0; group < groups; group++, at += 5) {
          let value = 0;
          for (let offset = 0; offset < 5; offset++) value = value * 900 + words[at + offset];
          if (value >= 281474976710656) throw new Error('pdf417barcode: a byte group is more than 6 bytes'); // 2^48
          const six = [0, 0, 0, 0, 0, 0];
          for (let byte = 5; byte >= 0; byte--) { six[byte] = value % 256; value = Math.floor(value / 256); }
          bytes.push(six[0], six[1], six[2], six[3], six[4], six[5]);
        }
        for (; at < end; at++) {
          if (words[at] > 255) throw new Error('pdf417barcode: a single byte codeword is above 255');
          bytes.push(words[at]);
        }
      }
    }
    let text;
    if (isUtf8) text = utf8Text(bytes);
    else {
      text = '';
      for (let at = 0; at < bytes.length; at += 8192) text += String.fromCharCode.apply(null, bytes.slice(at, at + 8192));
    }
    return { text: text, bytes: bytes };
  }

  /** True if modules row[at] to row[at + expected.length - 1] are the expected ones. */
  function modulesMatch(row, at, expected) {
    for (let index = 0; index < expected.length; index++) if ((row[at + index] ? 1 : 0) !== expected[index]) return false;
    return true;
  }

  /** Reads a clean symbol's matrix back: { text, bytes, codewords, rows, columns, errorLevel }.
   *  Throws if the matrix is damaged; it corrects no errors. */
  function decodeMatrix(matrix) {
    if (!matrix || !(matrix.length >= 3 && matrix.length <= 90)) throw new Error('pdf417barcode: a symbol has 3 to 90 rows');
    const lookup = patternCodewords();
    const rows = matrix.length, width = matrix[0] && matrix[0].length, columns = (width - 69) / 17;
    if (!(columns >= 1 && columns <= 30 && columns % 1 === 0)) throw new Error('pdf417barcode: not a PDF417 row width');
    if (rows * columns > MAX_CODEWORDS) throw new Error('pdf417barcode: more than 928 codewords (' + rows + ' rows of ' + columns + ')');
    const words = [], indicators = [];
    let level = -1;
    for (let rowIndex = 0; rowIndex < rows; rowIndex++) {
      const row = matrix[rowIndex], clusterNumber = rowIndex % 3;
      if (!row || row.length !== width) throw new Error('pdf417barcode: row ' + (rowIndex + 1) + ' is not as wide as the first');
      if (!modulesMatch(row, 0, START_MODULES) || !modulesMatch(row, width - 18, STOP_MODULES)) {
        throw new Error('pdf417barcode: row ' + (rowIndex + 1) + ' has no start or stop pattern');
      }
      const pair = [];
      for (let column = -1; column <= columns; column++) {    // -1 and `columns` are the row indicators
        const at = 17 + (column + 1) * 17;
        let moduleBits = 0;
        for (let index = 0; index < 17; index++) moduleBits = (moduleBits << 1) | (row[at + index] ? 1 : 0);
        const found = lookup.get(moduleBits);
        if (found === undefined || Math.floor(found / WORDS) !== clusterNumber) {
          throw new Error('pdf417barcode: row ' + (rowIndex + 1) + ', codeword ' + (column + 2) + ' cannot be read');
        }
        const codeword = found % WORDS;
        if (column === -1 && clusterNumber === 1) level = Math.floor((codeword % 30) / 3);
        if (column >= 0 && column < columns) words.push(codeword); else pair.push(codeword);
      }
      indicators.push(pair);
    }
    for (let rowIndex = 0; rowIndex < rows; rowIndex++) {
      const expected = rowIndicators(rowIndex, rows, columns, level);
      if (indicators[rowIndex][0] !== expected[0] || indicators[rowIndex][1] !== expected[1]) {
        throw new Error('pdf417barcode: row ' + (rowIndex + 1) + "'s row indicators do not match the symbol's rows, columns, and error level");
      }
    }
    const dataCount = words[0], ecCount = words.length - dataCount;
    if (!(dataCount >= 1 && dataCount <= words.length) || ecCount < 2 || (ecCount & (ecCount - 1))) {
      throw new Error('pdf417barcode: the length codeword does not fit the symbol');
    }
    if (ecCount !== 1 << (level + 1)) throw new Error('pdf417barcode: the error level in the row indicators does not match the error correction codewords');
    // The error correction is whole if the data gives the same error correction codewords
    // (the code is systematic, so this is the same as every syndrome being 0).
    const ec = ecCodewords(words, ecCount, dataCount);
    for (let index = 0; index < ecCount; index++) {
      if (ec[index] !== words[dataCount + index]) throw new Error('pdf417barcode: the error correction does not match (a damaged symbol)');
    }
    const data = words.slice(1, dataCount);
    while (data.length && data[data.length - 1] === PAD) data.pop();
    const result = decompact(data);
    result.codewords = words; result.rows = rows; result.columns = columns; result.errorLevel = level;
    return result;
  }

  return {
    encode: encode, toSVG: toSVG, toCanvas: toCanvas, decodeMatrix: decodeMatrix,
    table: { modules: modules, widths: widths, read: read, pack: pack, placeOf: placeOf, clusterOf: clusterOf, PACKED: PACKED.replace(/\s/g, '') },
    version: '0.0.1'
  };
});
