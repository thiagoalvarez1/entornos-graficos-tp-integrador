<?php
/*
FPDF - Free PDF generator
Copyright (C) 2001-2019 Olivier PLATHEY
http://www.fpdf.org

This program is free software; you can redistribute it and/or modify
it under the terms of the GNU Lesser General Public License as published by
the Free Software Foundation; either version 2.1 of the License, or
(at your option) any later version.
*/

define('FPDF_VERSION', '1.81');

class FPDF
{
    protected $page;               //current page number
    protected $n;                  //current object number
    protected $offsets;            //array of object offsets
    protected $buffer;             //buffer holding in-memory PDF
    protected $pages;              //array containing pages
    protected $state;              //current document state
    protected $compress;           //compression flag
    protected $k;                  //scale factor (number of points in user unit)
    protected $DefOrientation;     //default orientation
    protected $CurOrientation;     //current orientation
    protected $StdPageSizes;       //standard page sizes
    protected $DefPageSize;        //default page size
    protected $CurPageSize;        //current page size
    protected $CurRotation;        //current page rotation
    protected $PageSizes;          //array holding page sizes
    protected $wPt, $hPt;          //dimensions of current page in points
    protected $w, $h;              //dimensions of current page in user unit
    protected $lMargin;            //left margin
    protected $tMargin;            //top margin
    protected $rMargin;            //right margin
    protected $bMargin;            //page break margin
    protected $cMargin;            //cell margin
    protected $x, $y;              //current position in user unit for cell positioning
    protected $lasth;              //height of last printed cell
    protected $LineWidth;          //line width in user unit
    protected $fontpath;           //path containing fonts
    protected $CoreFonts;          //array of core font names
    protected $fonts;              //array of used fonts
    protected $FontFiles;          //array of font files
    protected $encodings;          //array of encodings
    protected $cmaps;              //array of ToUnicode CMaps
    protected $FontFamily;         //current font family
    protected $FontStyle;          //current font style
    protected $underline;          //underlining flag
    protected $CurrentFont;        //current font info
    protected $FontSizePt;         //current font size in points
    protected $FontSize;           //current font size in user unit
    protected $DrawColor;          //command to set draw color
    protected $FillColor;          //command to set fill color
    protected $TextColor;          //command to set text color
    protected $ColorFlag;          //indicates whether fill and text colors are different
    protected $WithAlpha;          //indicates if alpha channel is used
    protected $ws;                 //word spacing
    protected $images;             //array of used images
    protected $PageLinks;          //array of links in pages
    protected $links;              //array of internal links
    protected $AutoPageBreak;      //automatic page breaking
    protected $PageBreakTrigger;   //threshold used to trigger page breaks
    protected $InHeader;           //flag set when processing header
    protected $InFooter;           //flag set when processing footer
    protected $ZoomMode;           //zoom display mode
    protected $LayoutMode;         //layout display mode
    protected $title;              //title
    protected $subject;            //subject
    protected $author;             //author
    protected $keywords;           //keywords
    protected $creator;            //creator
    protected $AliasNbPages;       //alias for total number of pages
    protected $AliasNbPagesPNG;    //alias for total number of pages (PNG)
    protected $isutf8;             //indicates if document strings are encoded in UTF-8
    protected $UTF8Font;           //indicates if current font supports UTF-8
    protected $offsets_marked;     //offsets marked

    function __construct($orientation = 'P', $unit = 'mm', $size = 'A4')
    {
        $this->state = 0;
        $this->page = 0;
        $this->n = 2;
        $this->buffer = '';
        $this->pages = array();
        $this->PageSizes = array();
        $this->fonts = array();
        $this->FontFiles = array();
        $this->encodings = array();
        $this->cmaps = array();
        $this->images = array();
        $this->links = array();
        $this->InHeader = false;
        $this->InFooter = false;
        $this->lasth = 0;
        $this->FontFamily = '';
        $this->FontStyle = '';
        $this->FontSizePt = 12;
        $this->underline = false;
        $this->DrawColor = '0 G';
        $this->FillColor = '0 g';
        $this->TextColor = '0 g';
        $this->ColorFlag = false;
        $this->WithAlpha = false;
        $this->ws = 0;
        $this->offsets = array();
        $this->PageLinks = array();
        $this->ZoomMode = 'default';
        $this->LayoutMode = 'default';
        $this->title = '';
        $this->subject = '';
        $this->author = '';
        $this->keywords = '';
        $this->creator = '';
        $this->AliasNbPages = '{nb}';
        $this->AliasNbPagesPNG = '{nbpng}';
        $this->isutf8 = false;
        $this->UTF8Font = false;
        $this->offsets_marked = false;
        $this->CoreFonts = array('courier', 'helvetica', 'times', 'symbol', 'zapfdingbats');
        $this->StdPageSizes = array('a3' => array(841.89, 1190.55), 'a4' => array(595.28, 841.89), 'a5' => array(420.94, 595.28), 'letter' => array(612, 792), 'legal' => array(612, 1008));
        $this->setPageSize($size);
        $this->DefOrientation = $orientation;
        $this->CurOrientation = $orientation;
        $this->k = $this->_getk($unit);
        $this->w = $this->wPt / $this->k;
        $this->h = $this->hPt / $this->k;
        $this->SetMargins(10, 10, 10);
        $this->SetAutoPageBreak(true, 20);
        $this->SetFont('Arial', '', 12);
        $this->SetLineWidth(.2);
        $this->fontpath = __DIR__ . '/font/';
    }

    protected function _getk($unit)
    {
        switch ($unit) {
            case 'pt':
                return 1;
            case 'mm':
                return 72 / 25.4;
            case 'cm':
                return 72 / 2.54;
            case 'in':
                return 72;
            default:
                return 72 / 25.4;
        }
    }

    protected function setPageSize($size)
    {
        if (is_string($size))
            $size = strtolower($size);
        if (is_string($size) && isset($this->StdPageSizes[$size]))
            $a = $this->StdPageSizes[$size];
        elseif (is_array($size))
            $a = $size;
        else
            $a = $this->StdPageSizes['a4'];
        $this->DefPageSize = $a;
        $this->CurPageSize = $a;
        $this->wPt = $a[0];
        $this->hPt = $a[1];
    }

    function SetMargins($left, $top, $right = null)
    {
        $this->lMargin = $left;
        $this->tMargin = $top;
        $this->rMargin = $right === null ? $left : $right;
    }

    function SetAutoPageBreak($auto, $margin = 0)
    {
        $this->AutoPageBreak = $auto;
        $this->bMargin = $margin;
        $this->PageBreakTrigger = $this->h - $margin;
    }

    function SetDisplayMode($zoom = 'default', $layout = 'default')
    {
        $this->ZoomMode = $zoom;
        $this->LayoutMode = $layout;
    }

    function SetCompression($compress)
    {
        $this->compress = $compress;
    }

    function SetTitle($title, $isUTF8 = false)
    {
        $this->title = $title;
        $this->isutf8 = $isUTF8 ? true : $this->isutf8;
    }

    function SetSubject($subject, $isUTF8 = false)
    {
        $this->subject = $subject;
        $this->isutf8 = $isUTF8 ? true : $this->isutf8;
    }

    function SetAuthor($author, $isUTF8 = false)
    {
        $this->author = $author;
        $this->isutf8 = $isUTF8 ? true : $this->isutf8;
    }

    function SetKeywords($keywords, $isUTF8 = false)
    {
        $this->keywords = $keywords;
        $this->isutf8 = $isUTF8 ? true : $this->isutf8;
    }

    function SetCreator($creator, $isUTF8 = false)
    {
        $this->creator = $creator;
        $this->isutf8 = $isUTF8 ? true : $this->isutf8;
    }

    function AddPage($orientation = '', $size = '', $rotation = 0)
    {
        if ($this->state == 0)
            $this->Open();
        $family = $this->FontFamily;
        $style = $this->FontStyle;
        $fontsize = $this->FontSizePt;
        $lw = $this->LineWidth;
        $dc = $this->DrawColor;
        $fc = $this->FillColor;
        $tc = $this->TextColor;
        $cf = $this->ColorFlag;
        if ($orientation == '')
            $orientation = $this->DefOrientation;
        else
            $orientation = strtoupper($orientation[0]);
        if ($size == '')
            $size = $this->DefPageSize;
        else
            $this->setPageSize($size);
        $this->CurOrientation = $orientation;
        $this->CurPageSize = $this->DefPageSize;
        $this->CurRotation = $rotation;
        $this->wPt = $this->CurPageSize[0];
        $this->hPt = $this->CurPageSize[1];
        $this->w = $this->wPt / $this->k;
        $this->h = $this->hPt / $this->k;
        $this->PageBreakTrigger = $this->h - $this->bMargin;
        $this->x = $this->lMargin;
        $this->y = $this->tMargin;
        $this->FontFamily = '';
        $this->FontStyle = '';
        $this->FontSizePt = 12;
        $this->underline = false;
        $this->DrawColor = '0 G';
        $this->FillColor = '0 g';
        $this->TextColor = '0 g';
        $this->ColorFlag = false;
        $this->ws = 0;
        $this->pages[$this->page] = '';
        $this->PageLinks[$this->page] = array();
        $this->state = 2;
        $this->InHeader = true;
        $this->Header();
        $this->InHeader = false;
    }

    function Header() {}

    function Footer() {}

    function SetFont($family, $style = '', $size = 0)
    {
        $family = strtolower($family);
        if ($family == 'arial')
            $family = 'helvetica';
        if ($family == 'symbol' || $family == 'zapfdingbats')
            $style = '';
        if ($style)
            $style = strtoupper($style);
        if ($size == 0)
            $size = $this->FontSizePt;
        $this->FontSizePt = $size;
        $this->FontSize = $size / $this->k;
        $this->FontFamily = $family;
        $this->FontStyle = $style;
    }

    function SetTextColor($r, $g = null, $b = null)
    {
        if ($g === null) {
            $this->TextColor = sprintf('%.3f g', $r / 255);
        } else {
            $this->TextColor = sprintf('%.3f %.3f %.3f rg', $r / 255, $g / 255, $b / 255);
        }
        $this->ColorFlag = ($this->FillColor != $this->TextColor);
    }

    function SetDrawColor($r, $g = null, $b = null)
    {
        if ($g === null)
            $this->DrawColor = sprintf('%.3f G', $r / 255);
        else
            $this->DrawColor = sprintf('%.3f %.3f %.3f RG', $r / 255, $g / 255, $b / 255);
    }

    function SetFillColor($r, $g = null, $b = null)
    {
        if ($g === null)
            $this->FillColor = sprintf('%.3f g', $r / 255);
        else
            $this->FillColor = sprintf('%.3f %.3f %.3f rg', $r / 255, $g / 255, $b / 255);
        $this->ColorFlag = ($this->FillColor != $this->TextColor);
    }

    function SetLineWidth($width)
    {
        $this->LineWidth = $width;
    }

    function Cell($w, $h = 0, $txt = '', $border = 0, $ln = 0, $align = '', $fill = false, $link = '')
    {
        $k = $this->k;
        $x = $this->x;
        $y = $this->y;
        if ($this->y + $h > $this->PageBreakTrigger && $this->AutoPageBreak)
            $this->AddPage($this->CurOrientation);
        if ($fill || $border == 1) {
            $op = $fill ? 'f' : 'S';
            $s = sprintf('%.2f %.2f %.2f %.2f re %s ', $x * $k, ($this->h - $y) * $k, $w * $k, -$h * $k, $op);
            $this->_out($s);
        }
        if (is_string($border)) {
            if (strpos($border, 'L') !== false)
                $this->_out(sprintf('%.2f %.2f m %.2f %.2f l S ', $x * $k, ($this->h - $y) * $k, $x * $k, ($this->h - ($y + $h)) * $k));
            if (strpos($border, 'T') !== false)
                $this->_out(sprintf('%.2f %.2f m %.2f %.2f l S ', $x * $k, ($this->h - $y) * $k, ($x + $w) * $k, ($this->h - $y) * $k));
            if (strpos($border, 'R') !== false)
                $this->_out(sprintf('%.2f %.2f m %.2f %.2f l S ', ($x + $w) * $k, ($this->h - $y) * $k, ($x + $w) * $k, ($this->h - ($y + $h)) * $k));
            if (strpos($border, 'B') !== false)
                $this->_out(sprintf('%.2f %.2f m %.2f %.2f l S ', $x * $k, ($this->h - ($y + $h)) * $k, ($x + $w) * $k, ($this->h - ($y + $h)) * $k));
        }
        if ($txt !== '') {
            if ($align == 'R')
                $dx = $w - $this->cMargin;
            elseif ($align == 'C')
                $dx = ($w) / 2;
            else
                $dx = $this->cMargin;
            $this->_out('BT ' . $this->TextColor . ' ' . $this->_textstring($txt) . ' Tj ET');
        }
        $this->lasth = $h;
        if ($ln > 0) {
            $this->y += $h;
            $this->x = $this->lMargin;
        } else
            $this->x += $w;
    }

    function Ln($h = null)
    {
        $this->x = $this->lMargin;
        if ($h === null)
            $this->y += $this->lasth;
        else
            $this->y += $h;
    }

    function SetXY($x, $y)
    {
        $this->x = $x;
        $this->y = $y;
    }

    function SetX($x)
    {
        $this->x = $x;
    }

    function SetY($y)
    {
        $this->y = $y;
    }

    function Text($x, $y, $txt)
    {
        $s = sprintf('BT %.2f %.2f Td %s Tj ET', $x * $this->k, ($this->h - $y) * $this->k, $this->_textstring($txt));
        $this->_out($s);
    }

    function MultiCell($w, $h, $txt, $border = 0, $align = 'J', $fill = false)
    {
        $cw = $this->CurrentFont['cw'];
        if ($w == 0)
            $w = $this->w - $this->rMargin - $this->x;
        $wmax = ($w - 2 * $this->cMargin) * 1000 / $this->FontSize;
        $s = str_replace("\r", '', $txt);
        $nb = strlen($s);
        $sep = -1;
        $i = 0;
        $j = 0;
        $l = 0;
        $ns = 0;
        $nl = 1;
        while ($i < $nb) {
            $c = $s[$i];
            if ($c == "\n") {
                $this->Cell($w, $h, substr($s, $j, $i - $j), $border, 2, $align, $fill);
                $i++;
                $sep = -1;
                $j = $i;
                $l = 0;
                $ns = 0;
                $nl++;
                continue;
            }
            if ($c == ' ') {
                $sep = $i;
                $ls = $l;
                $ns++;
            }
            $l += $cw[$c];
            if ($l > $wmax) {
                if ($sep == -1) {
                    if ($i == $j)
                        $i++;
                    $this->Cell($w, $h, substr($s, $j, $i - $j), $border, 2, $align, $fill);
                } else {
                    $this->Cell($w, $h, substr($s, $j, $sep - $j), $border, 2, $align, $fill);
                    $i = $sep + 1;
                }
                $sep = -1;
                $j = $i;
                $l = 0;
                $ns = 0;
                $nl++;
            } else
                $i++;
        }
        if ($border && $border != 1)
            $b = $border;
        else
            $b = 0;
        if ($b)
            $this->Cell($w, $h, substr($s, $j, $i - $j), $b, 2, $align, $fill);
        else
            $this->Cell($w, $h, substr($s, $j, $i - $j), 0, 2, $align, $fill);
    }

    function Output($name = '', $dest = '')
    {
        if ($this->state < 3)
            $this->Close();
        $dest = $dest == '' ? 'I' : $dest;
        switch ($dest) {
            case 'I':
                header('Content-Type: application/pdf');
                header('Content-Disposition: inline; filename="' . $name . '"');
                echo $this->buffer;
                break;
            case 'D':
                header('Content-Type: application/pdf');
                header('Content-Disposition: attachment; filename="' . $name . '"');
                echo $this->buffer;
                break;
            case 'F':
                file_put_contents($name, $this->buffer);
                break;
            case 'S':
                return $this->buffer;
            default:
                return $this->buffer;
        }
        return '';
    }

    function Open()
    {
        $this->state = 1;
        $this->_out('%PDF-1.3');
    }

    function Close()
    {
        if ($this->state == 3)
            return;
        if ($this->page == 0)
            $this->AddPage();
        $this->InFooter = true;
        $this->Footer();
        $this->InFooter = false;
        $this->_enddoc();
    }

    protected function _enddoc()
    {
        $this->_out('%%EOF');
        $this->state = 3;
    }

    protected function _textstring($s)
    {
        $s = str_replace('\\', '\\\\', $s);
        $s = str_replace('(', '\\(', $s);
        $s = str_replace(')', '\\)', $s);
        $s = str_replace("\r", '', $s);
        return '(' . $s . ')';
    }

    protected function _out($s)
    {
        if ($this->state == 2)
            $this->pages[$this->page] .= $s . "\n";
        else
            $this->buffer .= $s . "\n";
    }
}
