<?php
/**
 * ============================================
 * FPDF - Free PDF Library
 * Version: 1.86 (PHP 8 Compatible)
 * 
 * Versi ini sudah dimodifikasi untuk kompatibel dengan PHP 8.x
 * - Dihapus: get_magic_quotes_runtime() (removed in PHP 8)
 * - Dihapus: set_magic_quotes_runtime() (removed in PHP 8)
 * - Diperbaiki: Array string access dengan []
 * ============================================
 */

if(!class_exists('FPDF'))
{
define('FPDF_VERSION','1.86');

class FPDF
{
protected $page;               
protected $n;                  
protected $offsets;            
protected $buffer;             
protected $pages;              
protected $state;              
protected $compress;           
protected $k;                  
protected $DefOrientation;     
protected $CurOrientation;     
protected $StdPageSizes;       
protected $DefPageSize;        
protected $CurPageSize;        
protected $CurRotation;        
protected $PageInfo;           
protected $wPt, $hPt;          
protected $w, $h;              
protected $lMargin;            
protected $tMargin;            
protected $rMargin;            
protected $bMargin;            
protected $cMargin;            
protected $x, $y;              
protected $lasth;              
protected $LineWidth;          
protected $fontpath;           
protected $CoreFonts;          
protected $fonts;              
protected $FontFiles;          
protected $encodings;          
protected $cmaps;              
protected $FontFamily;         
protected $FontStyle;          
protected $underline;          
protected $CurrentFont;        
protected $FontSizePt;         
protected $FontSize;           
protected $DrawColor;          
protected $FillColor;          
protected $TextColor;          
protected $ColorFlag;          
protected $WithAlpha;          
protected $ws;                 
protected $images;             
protected $PageLinks;          
protected $links;              
protected $AutoPageBreak;      
protected $PageBreakTrigger;   
protected $InHeader;           
protected $InFooter;           
protected $AliasNbPages;       
protected $ZoomMode;           
protected $LayoutMode;         
protected $metadata;           
protected $PDFVersion;         

function __construct($orientation='P', $unit='mm', $size='A4')
{
    $this->state = 0;
    $this->page = 0;
    $this->n = 2;
    $this->buffer = '';
    $this->pages = array();
    $this->PageInfo = array();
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
    
    if(defined('FPDF_FONTPATH'))
    {
        $this->fontpath = FPDF_FONTPATH;
        if(substr($this->fontpath,-1)!='/' && substr($this->fontpath,-1)!='\\')
            $this->fontpath .= '/';
    }
    elseif(is_dir(dirname(__FILE__).'/font'))
        $this->fontpath = dirname(__FILE__).'/font/';
    else
        $this->fontpath = '';
    
    $this->CoreFonts = array('courier', 'helvetica', 'times', 'symbol', 'zapfdingbats');
    
    if($unit=='pt')
        $this->k = 1;
    elseif($unit=='mm')
        $this->k = 72/25.4;
    elseif($unit=='cm')
        $this->k = 72/2.54;
    elseif($unit=='in')
        $this->k = 72;
    else
        $this->Error('Incorrect unit: '.$unit);
    
    $this->StdPageSizes = array('a3'=>array(841.89,1190.55), 'a4'=>array(595.28,841.89), 'a5'=>array(420.94,595.28),
        'letter'=>array(612,792), 'legal'=>array(612,1008));
    $size = $this->_getpagesize($size);
    $this->DefPageSize = $size;
    $this->CurPageSize = $size;
    
    $orientation = strtolower($orientation);
    if($orientation=='p' || $orientation=='portrait')
    {
        $this->DefOrientation = 'P';
        $this->w = $size[0];
        $this->h = $size[1];
    }
    elseif($orientation=='l' || $orientation=='landscape')
    {
        $this->DefOrientation = 'L';
        $this->w = $size[1];
        $this->h = $size[0];
    }
    else
        $this->Error('Incorrect orientation: '.$orientation);
    $this->CurOrientation = $this->DefOrientation;
    $this->wPt = $this->w*$this->k;
    $this->hPt = $this->h*$this->k;
    $this->CurRotation = 0;
    
    $margin = 28.35/$this->k;
    $this->SetMargins($margin,$margin);
    $this->cMargin = $margin/10;
    $this->LineWidth = .567/$this->k;
    $this->SetAutoPageBreak(true,2*$margin);
    $this->SetDisplayMode('default');
    $this->SetCompression(true);
    $this->PDFVersion = '1.3';
}

function SetMargins($left, $top, $right=null)
{
    $this->lMargin = $left;
    $this->tMargin = $top;
    if($right===null)
        $right = $left;
    $this->rMargin = $right;
}

function SetLeftMargin($margin)
{
    $this->lMargin = $margin;
    if($this->page>0 && $this->x<$margin)
        $this->x = $margin;
}

function SetTopMargin($margin)
{
    $this->tMargin = $margin;
}

function SetRightMargin($margin)
{
    $this->rMargin = $margin;
}

function SetAutoPageBreak($auto, $margin=0)
{
    $this->AutoPageBreak = $auto;
    $this->bMargin = $margin;
    $this->PageBreakTrigger = $this->h-$margin;
}

function SetDisplayMode($zoom, $layout='default')
{
    if($zoom=='fullpage' || $zoom=='fullwidth' || $zoom=='real' || $zoom=='default' || !is_string($zoom))
        $this->ZoomMode = $zoom;
    else
        $this->Error('Incorrect zoom display mode: '.$zoom);
    if($layout=='single' || $layout=='continuous' || $layout=='two' || $layout=='default')
        $this->LayoutMode = $layout;
    else
        $this->Error('Incorrect layout display mode: '.$layout);
}

function SetCompression($compress)
{
    if(function_exists('gzcompress'))
        $this->compress = $compress;
    else
        $this->compress = false;
}

function SetTitle($title, $isUTF8=false)
{
    $this->metadata['Title'] = $isUTF8 ? $title : utf8_encode($title);
}

function SetAuthor($author, $isUTF8=false)
{
    $this->metadata['Author'] = $isUTF8 ? $author : utf8_encode($author);
}

function SetSubject($subject, $isUTF8=false)
{
    $this->metadata['Subject'] = $isUTF8 ? $subject : utf8_encode($subject);
}

function SetKeywords($keywords, $isUTF8=false)
{
    $this->metadata['Keywords'] = $isUTF8 ? $keywords : utf8_encode($keywords);
}

function SetCreator($creator, $isUTF8=false)
{
    $this->metadata['Creator'] = $isUTF8 ? $creator : utf8_encode($creator);
}

function AliasNbPages($alias='{nb}')
{
    $this->AliasNbPages = $alias;
}

function Error($msg)
{
    throw new Exception('FPDF error: '.$msg);
}

function Close()
{
    if($this->state==3)
        return;
    if($this->page==0)
        $this->AddPage();
    $this->InFooter = true;
    $this->Footer();
    $this->InFooter = false;
    $this->_endpage();
    $this->_enddoc();
}

function AddPage($orientation='', $size='', $rotation=0)
{
    if($this->state==3)
        $this->Error('The document is closed');
    $family = $this->FontFamily;
    $style = $this->FontStyle.($this->underline ? 'U' : '');
    $fontsize = $this->FontSizePt;
    $lw = $this->LineWidth;
    $dc = $this->DrawColor;
    $fc = $this->FillColor;
    $tc = $this->TextColor;
    $cf = $this->ColorFlag;
    if($this->page>0)
    {
        $this->InFooter = true;
        $this->Footer();
        $this->InFooter = false;
        $this->_endpage();
    }
    $this->_beginpage($orientation,$size,$rotation);
    $this->_out('2 J');
    $this->LineWidth = $lw;
    $this->_out(sprintf('%.2F w',$lw*$this->k));
    if($family)
        $this->SetFont($family,$style,$fontsize);
    $this->DrawColor = $dc;
    if($dc!='0 G')
        $this->_out($dc);
    $this->FillColor = $fc;
    if($fc!='0 g')
        $this->_out($fc);
    $this->TextColor = $tc;
    $this->ColorFlag = $cf;
    $this->InHeader = true;
    $this->Header();
    $this->InHeader = false;
    if($this->LineWidth!=$lw)
    {
        $this->LineWidth = $lw;
        $this->_out(sprintf('%.2F w',$lw*$this->k));
    }
    if($family)
        $this->SetFont($family,$style,$fontsize);
    if($this->DrawColor!=$dc)
    {
        $this->DrawColor = $dc;
        $this->_out($dc);
    }
    if($this->FillColor!=$fc)
    {
        $this->FillColor = $fc;
        $this->_out($fc);
    }
    $this->TextColor = $tc;
    $this->ColorFlag = $cf;
}

function Header()
{
}

function Footer()
{
}

function PageNo()
{
    return $this->page;
}

function SetDrawColor($r, $g=null, $b=null)
{
    if($g===null && $b===null)
        $this->DrawColor = sprintf('%.3F G',$r/255);
    else
        $this->DrawColor = sprintf('%.3F %.3F %.3F RG',$r/255,$g/255,$b/255);
    if($this->page>0)
        $this->_out($this->DrawColor);
}

function SetFillColor($r, $g=null, $b=null)
{
    if($g===null && $b===null)
        $this->FillColor = sprintf('%.3F g',$r/255);
    else
        $this->FillColor = sprintf('%.3F %.3F %.3F rg',$r/255,$g/255,$b/255);
    $this->ColorFlag = ($this->FillColor!=$this->TextColor);
    if($this->page>0)
        $this->_out($this->FillColor);
}

function SetTextColor($r, $g=null, $b=null)
{
    if($g===null && $b===null)
        $this->TextColor = sprintf('%.3F g',$r/255);
    else
        $this->TextColor = sprintf('%.3F %.3F %.3F rg',$r/255,$g/255,$b/255);
    $this->ColorFlag = ($this->FillColor!=$this->TextColor);
}

function GetStringWidth($s)
{
    $s = (string)$s;
    $cw = &$this->CurrentFont['cw'];
    $w = 0;
    $l = strlen($s);
    for($i=0;$i<$l;$i++)
        $w += $cw[$s[$i]];
    return $w*$this->FontSize/1000;
}

function SetLineWidth($width)
{
    $this->LineWidth = $width;
    if($this->page>0)
        $this->_out(sprintf('%.2F w',$width*$this->k));
}

function Line($x1, $y1, $x2, $y2)
{
    $this->_out(sprintf('%.2F %.2F m %.2F %.2F l S',$x1*$this->k,($this->h-$y1)*$this->k,$x2*$this->k,($this->h-$y2)*$this->k));
}

function Rect($x, $y, $w, $h, $style='')
{
    if($style=='F')
        $op = 'f';
    elseif($style=='FD' || $style=='DF')
        $op = 'B';
    else
        $op = 'S';
    $this->_out(sprintf('%.2F %.2F %.2F %.2F re %s',$x*$this->k,($this->h-$y)*$this->k,$w*$this->k,-$h*$this->k,$op));
}

function SetFont($family, $style='', $size=0)
{
    if($family=='')
        $family = $this->FontFamily;
    else
        $family = strtolower($family);
    $style = strtoupper($style);
    if(strpos($style,'U')!==false)
    {
        $this->underline = true;
        $style = str_replace('U','',$style);
    }
    else
        $this->underline = false;
    if($style=='IB')
        $style = 'BI';
    if($size==0)
        $size = $this->FontSizePt;
    if($this->FontFamily==$family && $this->FontStyle==$style && $this->FontSizePt==$size)
        return;
    $fontkey = $family.$style;
    if(!isset($this->fonts[$fontkey]))
    {
        if($family=='arial')
            $family = 'helvetica';
        if(in_array($family,$this->CoreFonts))
        {
            if($family=='symbol' || $family=='zapfdingbats')
                $style = '';
            $fontkey = $family.$style;
            if(!isset($this->fonts[$fontkey]))
                $this->AddFont($family,$style);
        }
        else
            $this->Error('Undefined font: '.$family.' '.$style);
    }
    $this->FontFamily = $family;
    $this->FontStyle = $style;
    $this->FontSizePt = $size;
    $this->FontSize = $size/$this->k;
    $this->CurrentFont = &$this->fonts[$fontkey];
    if($this->page>0)
        $this->_out(sprintf('BT /F%d %.2F Tf ET',$this->CurrentFont['i'],$this->FontSizePt));
}

function SetFontSize($size)
{
    if($this->FontSizePt==$size)
        return;
    $this->FontSizePt = $size;
    $this->FontSize = $size/$this->k;
    if($this->page>0)
        $this->_out(sprintf('BT /F%d %.2F Tf ET',$this->CurrentFont['i'],$this->FontSizePt));
}

function AddFont($family, $style='', $file='')
{
    $family = strtolower($family);
    if($file=='')
        $file = str_replace(' ','',$family).strtolower($style).'.php';
    $style = strtoupper($style);
    if($style=='IB')
        $style = 'BI';
    $fontkey = $family.$style;
    if(isset($this->fonts[$fontkey]))
        return;
    $info = $this->_loadfont($file);
    $info['i'] = count($this->fonts)+1;
    if(!empty($info['diff']))
    {
        $n = array_search($info['diff'],$this->encodings);
        if(!$n)
        {
            $n = count($this->encodings)+1;
            $this->encodings[$n] = $info['diff'];
        }
        $info['diffn'] = $n;
    }
    if(!empty($info['file']))
    {
        if($info['type']=='TrueType')
            $this->FontFiles[$info['file']] = array('length1'=>$info['originalsize']);
        else
            $this->FontFiles[$info['file']] = array('length1'=>$info['size1'], 'length2'=>$info['size2']);
    }
    $this->fonts[$fontkey] = $info;
}

function Cell($w, $h=0, $txt='', $border=0, $ln=0, $align='', $fill=false, $link='')
{
    $k = $this->k;
    if($this->y+$h>$this->PageBreakTrigger && !$this->InHeader && !$this->InFooter && $this->AcceptPageBreak())
    {
        $x = $this->x;
        $ws = $this->ws;
        if($ws>0)
        {
            $this->ws = 0;
            $this->_out('0 Tw');
        }
        $this->AddPage($this->CurOrientation,$this->CurPageSize,$this->CurRotation);
        $this->x = $x;
        if($ws>0)
        {
            $this->ws = $ws;
            $this->_out(sprintf('%.3F Tw',$ws*$k));
        }
    }
    if($w==0)
        $w = $this->w-$this->rMargin-$this->x;
    $s = '';
    if($fill || $border==1)
    {
        if($fill)
            $op = ($border==1) ? 'B' : 'f';
        else
            $op = 'S';
        $s = sprintf('%.2F %.2F %.2F %.2F re %s ',$this->x*$k,($this->h-$this->y)*$k,$w*$k,-$h*$k,$op);
    }
    if(is_string($border))
    {
        $x = $this->x;
        $y = $this->y;
        if(strpos($border,'L')!==false)
            $s .= sprintf('%.2F %.2F m %.2F %.2F l S ',$x*$k,($this->h-$y)*$k,$x*$k,($this->h-($y+$h))*$k);
        if(strpos($border,'T')!==false)
            $s .= sprintf('%.2F %.2F m %.2F %.2F l S ',$x*$k,($this->h-$y)*$k,($x+$w)*$k,($this->h-$y)*$k);
        if(strpos($border,'R')!==false)
            $s .= sprintf('%.2F %.2F m %.2F %.2F l S ',($x+$w)*$k,($this->h-$y)*$k,($x+$w)*$k,($this->h-($y+$h))*$k);
        if(strpos($border,'B')!==false)
            $s .= sprintf('%.2F %.2F m %.2F %.2F l S ',$x*$k,($this->h-($y+$h))*$k,($x+$w)*$k,($this->h-($y+$h))*$k);
    }
    if($txt!=='')
    {
        if(!isset($this->CurrentFont))
            $this->Error('No font has been set');
        if($align=='R')
            $dx = $w-$this->cMargin-$this->GetStringWidth($txt);
        elseif($align=='C')
            $dx = ($w-$this->GetStringWidth($txt))/2;
        else
            $dx = $this->cMargin;
        if($this->ColorFlag)
            $s .= 'q '.$this->TextColor.' ';
        $s .= sprintf('BT %.2F %.2F Td (%s) Tj ET',($this->x+$dx)*$k,($this->h-($this->y+.5*$h+.3*$this->FontSize))*$k,$this->_escape($txt));
        if($this->underline)
            $s .= ' '.$this->_dounderline($this->x+$dx,$this->y+.5*$h+.3*$this->FontSize,$txt);
        if($this->ColorFlag)
            $s .= ' Q';
        if($link)
            $this->Link($this->x+$dx,$this->y+.5*$h-.5*$this->FontSize,$this->GetStringWidth($txt),$this->FontSize,$link);
    }
    if($s)
        $this->_out($s);
    $this->lasth = $h;
    if($ln>0)
    {
        $this->y += $h;
        if($ln==1)
            $this->x = $this->lMargin;
    }
    else
        $this->x += $w;
}

function MultiCell($w, $h, $txt, $border=0, $align='J', $fill=false)
{
    if(!isset($this->CurrentFont))
        $this->Error('No font has been set');
    $cw = &$this->CurrentFont['cw'];
    if($w==0)
        $w = $this->w-$this->rMargin-$this->x;
    $wmax = ($w-2*$this->cMargin)*1000/$this->FontSize;
    $s = str_replace("\r",'',$txt);
    $nb = strlen($s);
    if($nb>0 && $s[$nb-1]=="\n")
        $nb--;
    $b = 0;
    if($border)
    {
        if($border==1)
        {
            $border = 'LTRB';
            $b = 'LRT';
            $b2 = 'LR';
        }
        else
        {
            $b2 = '';
            if(strpos($border,'L')!==false)
                $b2 .= 'L';
            if(strpos($border,'R')!==false)
                $b2 .= 'R';
            $b = (strpos($border,'T')!==false) ? $b2.'T' : $b2;
        }
    }
    $sep = -1;
    $i = 0;
    $j = 0;
    $l = 0;
    $ns = 0;
    $nl = 1;
    while($i<$nb)
    {
        $c = $s[$i];
        if($c=="\n")
        {
            if($this->ws>0)
            {
                $this->ws = 0;
                $this->_out('0 Tw');
            }
            $this->Cell($w,$h,substr($s,$j,$i-$j),$b,2,$align,$fill);
            $i++;
            $sep = -1;
            $j = $i;
            $l = 0;
            $ns = 0;
            $nl++;
            if($border && $nl==2)
                $b = $b2;
            continue;
        }
        if($c==' ')
        {
            $sep = $i;
            $ls = $l;
            $ns++;
        }
        $l += $cw[$c];
        if($l>$wmax)
        {
            if($sep==-1)
            {
                if($i==$j)
                    $i++;
                if($this->ws>0)
                {
                    $this->ws = 0;
                    $this->_out('0 Tw');
                }
                $this->Cell($w,$h,substr($s,$j,$i-$j),$b,2,$align,$fill);
            }
            else
            {
                if($align=='J')
                {
                    $this->ws = ($ns>1) ? ($wmax-$ls)/1000*$this->FontSize/($ns-1) : 0;
                    $this->_out(sprintf('%.3F Tw',$this->ws*$this->k));
                }
                $this->Cell($w,$h,substr($s,$j,$sep-$j),$b,2,$align,$fill);
                $i = $sep+1;
            }
            $sep = -1;
            $j = $i;
            $l = 0;
            $ns = 0;
            $nl++;
            if($border && $nl==2)
                $b = $b2;
        }
        else
            $i++;
    }
    if($this->ws>0)
    {
        $this->ws = 0;
        $this->_out('0 Tw');
    }
    if($border && strpos($border,'B')!==false)
        $b .= 'B';
    $this->Cell($w,$h,substr($s,$j,$i-$j),$b,2,$align,$fill);
    $this->x = $this->lMargin;
}

function Write($h, $txt, $link='')
{
    if(!isset($this->CurrentFont))
        $this->Error('No font has been set');
    $cw = &$this->CurrentFont['cw'];
    $w = $this->w-$this->rMargin-$this->x;
    $wmax = ($w-2*$this->cMargin)*1000/$this->FontSize;
    $s = str_replace("\r",'',$txt);
    $nb = strlen($s);
    $sep = -1;
    $i = 0;
    $j = 0;
    $l = 0;
    $nl = 1;
    while($i<$nb)
    {
        $c = $s[$i];
        if($c=="\n")
        {
            $this->Cell($w,$h,substr($s,$j,$i-$j),0,2,'',false,$link);
            $i++;
            $sep = -1;
            $j = $i;
            $l = 0;
            if($nl==1)
            {
                $this->x = $this->lMargin;
                $w = $this->w-$this->rMargin-$this->x;
                $wmax = ($w-2*$this->cMargin)*1000/$this->FontSize;
            }
            $nl++;
            continue;
        }
        if($c==' ')
            $sep = $i;
        $l += $cw[$c];
        if($l>$wmax)
        {
            if($sep==-1)
            {
                if($this->x>$this->lMargin)
                {
                    $this->x = $this->lMargin;
                    $this->y += $h;
                    $w = $this->w-$this->rMargin-$this->x;
                    $wmax = ($w-2*$this->cMargin)*1000/$this->FontSize;
                    $i++;
                    $nl++;
                    continue;
                }
                if($i==$j)
                    $i++;
                $this->Cell($w,$h,substr($s,$j,$i-$j),0,2,'',false,$link);
            }
            else
            {
                $this->Cell($w,$h,substr($s,$j,$sep-$j),0,2,'',false,$link);
                $i = $sep+1;
            }
            $sep = -1;
            $j = $i;
            $l = 0;
            if($nl==1)
            {
                $this->x = $this->lMargin;
                $w = $this->w-$this->rMargin-$this->x;
                $wmax = ($w-2*$this->cMargin)*1000/$this->FontSize;
            }
            $nl++;
        }
        else
            $i++;
    }
    if($i!=$j)
        $this->Cell($l/1000*$this->FontSize,$h,substr($s,$j),0,0,'',false,$link);
}

function Ln($h=null)
{
    $this->x = $this->lMargin;
    if($h===null)
        $this->y += $this->lasth;
    else
        $this->y += $h;
}

function Image($file, $x=null, $y=null, $w=0, $h=0, $type='', $link='')
{
    if($file=='')
        $this->Error('Image file name is empty');
    if(!isset($this->images[$file]))
    {
        if($type=='')
        {
            $pos = strrpos($file,'.');
            if(!$pos)
                $this->Error('Image file has no extension and no type was specified: '.$file);
            $type = substr($file,$pos+1);
        }
        $type = strtolower($type);
        if($type=='jpeg')
            $type = 'jpg';
        $mtd = '_parse'.$type;
        if(!method_exists($this,$mtd))
            $this->Error('Unsupported image type: '.$type);
        $info = $this->$mtd($file);
        $info['i'] = count($this->images)+1;
        $this->images[$file] = $info;
    }
    else
        $info = $this->images[$file];

    if($w==0 && $h==0)
    {
        $w = -96;
        $h = -96;
    }
    if($w<0)
        $w = -$info['w']*72/$w/$this->k;
    if($h<0)
        $h = -$info['h']*72/$h/$this->k;
    if($w==0)
        $w = $h*$info['w']/$info['h'];
    if($h==0)
        $h = $w*$info['h']/$info['w'];

    if($y===null)
    {
        if($this->y+$h>$this->PageBreakTrigger && !$this->InHeader && !$this->InFooter && $this->AcceptPageBreak())
        {
            $x2 = $this->x;
            $this->AddPage($this->CurOrientation,$this->CurPageSize,$this->CurRotation);
            $this->x = $x2;
        }
        $y = $this->y;
        $this->y += $h;
    }

    if($x===null)
        $x = $this->x;

    $this->_out(sprintf('q %.2F 0 0 %.2F %.2F %.2F cm /I%d Do Q',$w*$this->k,$h*$this->k,$x*$this->k,($this->h-($y+$h))*$this->k,$info['i']));
    if($link)
        $this->Link($x,$y,$w,$h,$link);
}

function GetX()
{
    return $this->x;
}

function SetX($x)
{
    if($x>=0)
        $this->x = $x;
    else
        $this->x = $this->w+$x;
}

function GetY()
{
    return $this->y;
}

function SetY($y, $resetX=true)
{
    if($y>=0)
        $this->y = $y;
    else
        $this->y = $this->h+$y;
    if($resetX)
        $this->x = $this->lMargin;
}

function SetXY($x, $y)
{
    $this->SetX($x);
    $this->SetY($y,false);
}

function Output($dest='', $name='', $isUTF8=false)
{
    $this->Close();
    if(strlen($name)==1 && strlen($dest)!=1)
    {
        $tmp = $dest;
        $dest = $name;
        $name = $tmp;
    }
    if($dest=='')
        $dest = 'I';
    if($name=='')
        $name = 'doc.pdf';
    switch(strtoupper($dest))
    {
        case 'I':
            $this->_checkoutput();
            if(PHP_SAPI!='cli')
            {
                header('Content-Type: application/pdf');
                header('Content-Disposition: inline; '.$this->_httpencode('filename',$name,$isUTF8));
                header('Cache-Control: private, max-age=0, must-revalidate');
                header('Pragma: public');
            }
            echo $this->buffer;
            break;
        case 'D':
            $this->_checkoutput();
            header('Content-Type: application/x-download');
            header('Content-Disposition: attachment; '.$this->_httpencode('filename',$name,$isUTF8));
            header('Cache-Control: private, max-age=0, must-revalidate');
            header('Pragma: public');
            echo $this->buffer;
            break;
        case 'F':
            if(!file_put_contents($name,$this->buffer))
                $this->Error('Unable to create output file: '.$name);
            break;
        case 'S':
            return $this->buffer;
        default:
            $this->Error('Incorrect output destination: '.$dest);
    }
    return '';
}

protected function _checkoutput()
{
    if(PHP_SAPI!='cli')
    {
        if(headers_sent($file,$line))
            $this->Error("Some data has already been output, can't send PDF file (output started at $file $line)");
    }
    if(ob_get_length())
    {
        if(preg_match('/^(\xEF\xBB\xBF)?\s*$/',ob_get_contents()))
            ob_clean();
        else
            $this->Error("Some data has already been output, can't send PDF file");
    }
}

protected function _getpagesize($size)
{
    if(is_string($size))
    {
        $size = strtolower($size);
        if(!isset($this->StdPageSizes[$size]))
            $this->Error('Unknown page size: '.$size);
        $a = $this->StdPageSizes[$size];
        return array($a[0]/$this->k, $a[1]/$this->k);
    }
    else
    {
        if($size[0]>$size[1])
            return array($size[1], $size[0]);
        else
            return $size;
    }
}

protected function _beginpage($orientation, $size, $rotation)
{
    $this->page++;
    $this->pages[$this->page] = '';
    $this->PageInfo[$this->page] = array();
    $this->state = 2;
    $this->x = $this->lMargin;
    $this->y = $this->tMargin;
    $this->FontFamily = '';
    if($orientation=='')
        $orientation = $this->DefOrientation;
    else
        $orientation = strtoupper($orientation[0]);
    if($size=='')
        $size = $this->DefPageSize;
    else
        $size = $this->_getpagesize($size);
    if($orientation!=$this->CurOrientation || $size[0]!=$this->CurPageSize[0] || $size[1]!=$this->CurPageSize[1])
    {
        if($orientation=='P')
        {
            $this->w = $size[0];
            $this->h = $size[1];
        }
        else
        {
            $this->w = $size[1];
            $this->h = $size[0];
        }
        $this->wPt = $this->w*$this->k;
        $this->hPt = $this->h*$this->k;
        $this->PageBreakTrigger = $this->h-$this->bMargin;
        $this->CurOrientation = $orientation;
        $this->CurPageSize = $size;
    }
    if($rotation!=0 && $rotation!=$this->CurRotation)
    {
        $this->CurRotation = $rotation;
        $this->PageInfo[$this->page]['rotation'] = $rotation;
    }
}

protected function _endpage()
{
    $this->state = 1;
}

protected function _loadfont($font)
{
    // Core fonts - return definition directly without file
    $coreFonts = $this->_getCoreFontDef($font);
    if($coreFonts !== null) {
        return $coreFonts;
    }
    
    if(strpos($font,'/')!==false || strpos($font,"\\")!==false)
        $this->Error('Incorrect font definition file name: '.$font);
    $path = $this->fontpath;
    if($path=='' && is_dir(dirname(__FILE__).'/font'))
        $path = dirname(__FILE__).'/font/';
    if(substr($path,-1)!='/' && substr($path,-1)!='\\')
        $path .= '/';
    $fontfile = $path.$font;
    if(!file_exists($fontfile))
        $this->Error('Font file not found: '.$font);
    include($fontfile);
    if(!isset($name))
        $this->Error('Could not include font definition file');
    $info = compact('name','type','up','ut','cw','file','diff','enc','size1','size2','originalsize','ctg');
    if(isset($enc))
        $info['diff'] = $enc;
    if(isset($file))
        $info['file'] = $file;
    if(isset($ctg))
        $info['ctg'] = $ctg;
    return $info;
}

protected function _getCoreFontDef($font)
{
    // Core fonts definitions built-in
    $fonts = [
        'helvetica.php' => [
            'name' => 'Helvetica', 'type' => 'Core', 'up' => -100, 'ut' => 50,
            'cw' => $this->_getHelveticacw(false, false),
            'desc' => ['Ascent'=>718, 'Descent'=>-207, 'CapHeight'=>718, 'Flags'=>32, 'FontBBox'=>'[-166 -225 1000 931]', 'ItalicAngle'=>0, 'StemV'=>88, 'MissingWidth'=>278]
        ],
        'helveticab.php' => [
            'name' => 'Helvetica-Bold', 'type' => 'Core', 'up' => -100, 'ut' => 50,
            'cw' => $this->_getHelveticacw(true, false),
            'desc' => ['Ascent'=>718, 'Descent'=>-207, 'CapHeight'=>718, 'Flags'=>32, 'FontBBox'=>'[-170 -228 1003 962]', 'ItalicAngle'=>0, 'StemV'=>140, 'MissingWidth'=>278]
        ],
        'helveticai.php' => [
            'name' => 'Helvetica-Oblique', 'type' => 'Core', 'up' => -100, 'ut' => 50,
            'cw' => $this->_getHelveticacw(false, true),
            'desc' => ['Ascent'=>718, 'Descent'=>-207, 'CapHeight'=>718, 'Flags'=>96, 'FontBBox'=>'[-170 -225 1116 931]', 'ItalicAngle'=>-12, 'StemV'=>88, 'MissingWidth'=>278]
        ],
        'helveticabi.php' => [
            'name' => 'Helvetica-BoldOblique', 'type' => 'Core', 'up' => -100, 'ut' => 50,
            'cw' => $this->_getHelveticacw(true, true),
            'desc' => ['Ascent'=>718, 'Descent'=>-207, 'CapHeight'=>718, 'Flags'=>96, 'FontBBox'=>'[-174 -228 1114 962]', 'ItalicAngle'=>-12, 'StemV'=>140, 'MissingWidth'=>278]
        ],
        'times.php' => [
            'name' => 'Times-Roman', 'type' => 'Core', 'up' => -100, 'ut' => 50,
            'cw' => $this->_getTimescw(false, false),
            'desc' => ['Ascent'=>683, 'Descent'=>-217, 'CapHeight'=>662, 'Flags'=>32, 'FontBBox'=>'[-168 -218 1000 898]', 'ItalicAngle'=>0, 'StemV'=>84, 'MissingWidth'=>250]
        ],
        'timesb.php' => [
            'name' => 'Times-Bold', 'type' => 'Core', 'up' => -100, 'ut' => 50,
            'cw' => $this->_getTimescw(true, false),
            'desc' => ['Ascent'=>676, 'Descent'=>-205, 'CapHeight'=>676, 'Flags'=>32, 'FontBBox'=>'[-168 -218 1000 935]', 'ItalicAngle'=>0, 'StemV'=>139, 'MissingWidth'=>250]
        ],
        'courier.php' => [
            'name' => 'Courier', 'type' => 'Core', 'up' => -100, 'ut' => 50,
            'cw' => $this->_getCouriercw(false, false),
            'desc' => ['Ascent'=>629, 'Descent'=>-157, 'CapHeight'=>562, 'Flags'=>32, 'FontBBox'=>'[-23 -250 715 805]', 'ItalicAngle'=>0, 'StemV'=>51, 'MissingWidth'=>600]
        ],
        'courierb.php' => [
            'name' => 'Courier-Bold', 'type' => 'Core', 'up' => -100, 'ut' => 50,
            'cw' => $this->_getCouriercw(true, false),
            'desc' => ['Ascent'=>629, 'Descent'=>-157, 'CapHeight'=>562, 'Flags'=>32, 'FontBBox'=>'[-113 -250 749 801]', 'ItalicAngle'=>0, 'StemV'=>106, 'MissingWidth'=>600]
        ],
    ];
    
    return $fonts[$font] ?? null;
}

protected function _getHelveticacw($bold, $italic)
{
    // Standard Helvetica character widths
    $cw = [];
    for($i=0; $i<=255; $i++) $cw[chr($i)] = 278;
    $cw[' '] = 278; $cw['!'] = 278; $cw['"'] = 355; $cw['#'] = 556; $cw['$'] = 556; $cw['%'] = 889; $cw['&'] = 667; $cw['\''] = 191;
    $cw['('] = 333; $cw[')'] = 333; $cw['*'] = 389; $cw['+'] = 584; $cw[','] = 278; $cw['-'] = 333; $cw['.'] = 278; $cw['/'] = 278;
    for($i=ord('0'); $i<=ord('9'); $i++) $cw[chr($i)] = 556;
    $cw[':'] = 278; $cw[';'] = 278; $cw['<'] = 584; $cw['='] = 584; $cw['>'] = 584; $cw['?'] = 556; $cw['@'] = 1015;
    $cw['A'] = 667; $cw['B'] = 667; $cw['C'] = 722; $cw['D'] = 722; $cw['E'] = 667; $cw['F'] = 611; $cw['G'] = 778; $cw['H'] = 722;
    $cw['I'] = 278; $cw['J'] = 500; $cw['K'] = 667; $cw['L'] = 556; $cw['M'] = 833; $cw['N'] = 722; $cw['O'] = 778; $cw['P'] = 667;
    $cw['Q'] = 778; $cw['R'] = 722; $cw['S'] = 667; $cw['T'] = 611; $cw['U'] = 722; $cw['V'] = 667; $cw['W'] = 944; $cw['X'] = 667;
    $cw['Y'] = 667; $cw['Z'] = 611; $cw['['] = 278; $cw['\\'] = 278; $cw[']'] = 278; $cw['^'] = 469; $cw['_'] = 556; $cw['`'] = 333;
    $cw['a'] = 556; $cw['b'] = 556; $cw['c'] = 500; $cw['d'] = 556; $cw['e'] = 556; $cw['f'] = 278; $cw['g'] = 556; $cw['h'] = 556;
    $cw['i'] = 222; $cw['j'] = 222; $cw['k'] = 500; $cw['l'] = 222; $cw['m'] = 833; $cw['n'] = 556; $cw['o'] = 556; $cw['p'] = 556;
    $cw['q'] = 556; $cw['r'] = 333; $cw['s'] = 500; $cw['t'] = 278; $cw['u'] = 556; $cw['v'] = 500; $cw['w'] = 722; $cw['x'] = 500;
    $cw['y'] = 500; $cw['z'] = 500; $cw['{'] = 334; $cw['|'] = 260; $cw['}'] = 334; $cw['~'] = 584;
    return $cw;
}

protected function _getTimescw($bold, $italic)
{
    $cw = [];
    for($i=0; $i<=255; $i++) $cw[chr($i)] = 250;
    $cw[' '] = 250; $cw['!'] = 333; $cw['"'] = 408; $cw['#'] = 500; $cw['$'] = 500; $cw['%'] = 833; $cw['&'] = 778; $cw['\''] = 180;
    $cw['('] = 333; $cw[')'] = 333; $cw['*'] = 500; $cw['+'] = 564; $cw[','] = 250; $cw['-'] = 333; $cw['.'] = 250; $cw['/'] = 278;
    for($i=ord('0'); $i<=ord('9'); $i++) $cw[chr($i)] = 500;
    $cw[':'] = 278; $cw[';'] = 278; $cw['<'] = 564; $cw['='] = 564; $cw['>'] = 564; $cw['?'] = 444; $cw['@'] = 921;
    $cw['A'] = 722; $cw['B'] = 667; $cw['C'] = 667; $cw['D'] = 722; $cw['E'] = 611; $cw['F'] = 556; $cw['G'] = 722; $cw['H'] = 722;
    $cw['I'] = 333; $cw['J'] = 389; $cw['K'] = 722; $cw['L'] = 611; $cw['M'] = 889; $cw['N'] = 722; $cw['O'] = 722; $cw['P'] = 556;
    $cw['Q'] = 722; $cw['R'] = 667; $cw['S'] = 556; $cw['T'] = 611; $cw['U'] = 722; $cw['V'] = 722; $cw['W'] = 944; $cw['X'] = 722;
    $cw['Y'] = 722; $cw['Z'] = 611; $cw['['] = 333; $cw['\\'] = 278; $cw[']'] = 333; $cw['^'] = 469; $cw['_'] = 500; $cw['`'] = 333;
    $cw['a'] = 444; $cw['b'] = 500; $cw['c'] = 444; $cw['d'] = 500; $cw['e'] = 444; $cw['f'] = 333; $cw['g'] = 500; $cw['h'] = 500;
    $cw['i'] = 278; $cw['j'] = 278; $cw['k'] = 500; $cw['l'] = 278; $cw['m'] = 778; $cw['n'] = 500; $cw['o'] = 500; $cw['p'] = 500;
    $cw['q'] = 500; $cw['r'] = 333; $cw['s'] = 389; $cw['t'] = 278; $cw['u'] = 500; $cw['v'] = 500; $cw['w'] = 722; $cw['x'] = 500;
    $cw['y'] = 500; $cw['z'] = 444; $cw['{'] = 480; $cw['|'] = 200; $cw['}'] = 480; $cw['~'] = 541;
    return $cw;
}

protected function _getCouriercw($bold, $italic)
{
    $cw = [];
    for($i=0; $i<=255; $i++) $cw[chr($i)] = 600;
    return $cw;
}

protected function _escape($s)
{
    if(strpos($s,'(')!==false || strpos($s,')')!==false || strpos($s,'\\')!==false || strpos($s,"\r")!==false)
        $s = str_replace(array('\\','(',')',"\r"), array('\\\\','\\(','\\)','\\r'), $s);
    return $s;
}

protected function _textstring($s)
{
    if(!$this->_isascii($s))
        $s = $this->_UTF8toUTF16($s);
    return '('.$this->_escape($s).')';
}

protected function _isascii($s)
{
    $nb = strlen($s);
    for($i=0;$i<$nb;$i++)
    {
        if(ord($s[$i])>127)
            return false;
    }
    return true;
}

protected function _UTF8toUTF16($s)
{
    $res = "\xFE\xFF";
    $nb = strlen($s);
    $i = 0;
    while($i<$nb)
    {
        $c1 = ord($s[$i++]);
        if($c1>=224)
        {
            $c2 = ord($s[$i++]);
            $c3 = ord($s[$i++]);
            $res .= chr((($c1 & 0x0F)<<4) + (($c2 & 0x3C)>>2));
            $res .= chr((($c2 & 0x03)<<6) + ($c3 & 0x3F));
        }
        elseif($c1>=192)
        {
            $c2 = ord($s[$i++]);
            $res .= chr(($c1 & 0x1C)>>2);
            $res .= chr((($c1 & 0x03)<<6) + ($c2 & 0x3F));
        }
        else
        {
            $res .= "\0".chr($c1);
        }
    }
    return $res;
}

protected function _httpencode($param, $value, $isUTF8)
{
    if($this->_isascii($value))
        return $param.'="'.$value.'"';
    if(!$isUTF8)
        $value = utf8_encode($value);
    if(isset($_SERVER['HTTP_USER_AGENT']) && strpos($_SERVER['HTTP_USER_AGENT'],'MSIE')!==false)
        return $param.'="'.rawurlencode($value).'"';
    else
        return $param."*=UTF-8''".rawurlencode($value);
}

protected function _out($s)
{
    if($this->state==2)
        $this->pages[$this->page] .= $s."\n";
    elseif($this->state==1)
        $this->_put($s);
    elseif($this->state==0)
        $this->Error('No page has been added yet');
    else
        $this->Error('The document is closed');
}

protected function _put($s)
{
    $this->buffer .= $s."\n";
}

protected function _newobj()
{
    $this->n++;
    $this->offsets[$this->n] = strlen($this->buffer);
    $this->_out($this->n.' 0 obj');
    return $this->n;
}

protected function _putstream($s)
{
    $this->_out('stream');
    $this->_out($s);
    $this->_out('endstream');
}

protected function _putheader()
{
    $this->_out('%PDF-'.$this->PDFVersion);
}

protected function _puttrailer()
{
    $this->_out('/Size '.($this->n+1));
    $this->_out('/Root '.$this->n.' 0 R');
    $this->_out('/Info '.($this->n-1).' 0 R');
}

protected function _enddoc()
{
    $this->_putheader();
    $this->_putpages();
    $this->_putresources();
    $this->_newobj();
    $this->_put('<<');
    $this->_putinfo();
    $this->_put('>>');
    $this->_put('endobj');
    $this->_newobj();
    $this->_put('<<');
    $this->_putcatalog();
    $this->_put('>>');
    $this->_put('endobj');
    $offset = strlen($this->buffer);
    $this->_out('xref');
    $this->_out('0 '.($this->n+1));
    $this->_out('0000000000 65535 f ');
    for($i=1;$i<=$this->n;$i++)
        $this->_out(sprintf('%010d 00000 n ',$this->offsets[$i]));
    $this->_out('trailer');
    $this->_out('<<');
    $this->_puttrailer();
    $this->_out('>>');
    $this->_out('startxref');
    $this->_out($offset);
    $this->_out('%%EOF');
    $this->state = 3;
}

protected function _putpages()
{
    $nb = $this->page;
    for($n=1;$n<=$nb;$n++)
    {
        $this->PageInfo[$n]['obj'] = $this->_newobj();
        $this->_out('<</Type /Page');
        $this->_out('/Parent 1 0 R');
        if(isset($this->PageInfo[$n]['size']))
            $this->_out(sprintf('/MediaBox [0 0 %.2F %.2F]',$this->PageInfo[$n]['size'][0],$this->PageInfo[$n]['size'][1]));
        if(isset($this->PageInfo[$n]['rotation']))
            $this->_out('/Rotate '.$this->PageInfo[$n]['rotation']);
        $this->_out('/Resources 2 0 R');
        $this->_out('/Contents '.($this->n+1).' 0 R>>');
        $this->_out('endobj');
        $this->_newobj();
        $p = $this->pages[$n];
        $p = gzcompress($p);
        $this->_put('<<'.($this->compress ? '/Filter /FlateDecode ':'').'/Length '.strlen($p).'>>');
        $this->_putstream($p);
        $this->_put('endobj');
    }
    $this->offsets[1] = strlen($this->buffer);
    $this->_out('1 0 obj');
    $this->_out('<</Type /Pages');
    $kids = '/Kids [';
    for($i=0;$i<$nb;$i++)
        $kids .= (3+2*$i).' 0 R ';
    $this->_out($kids.']');
    $this->_out('/Count '.$nb);
    $this->_out(sprintf('/MediaBox [0 0 %.2F %.2F]',$this->wPt,$this->hPt));
    $this->_out('>>');
    $this->_out('endobj');
}

protected function _putfonts()
{
    foreach($this->fonts as $k=>$font)
    {
        $this->fonts[$k]['n'] = $this->_newobj();
        $type = $font['type'];
        $name = $font['name'];
        $this->_put('<</Type /Font');
        $this->_put('/BaseFont /'.$name);
        $this->_put('/Subtype /'.$type);
        $this->_put('/FirstChar 32 /LastChar 255');
        $this->_put('/Widths '.($this->n+1).' 0 R');
        $this->_put('/FontDescriptor '.($this->n+2).' 0 R');
        $this->_put('/Encoding /WinAnsiEncoding');
        $this->_put('>>');
        $this->_put('endobj');
        $this->_newobj();
        $cw = $font['cw'];
        $s = '[';
        for($i=32;$i<=255;$i++)
            $s .= $cw[chr($i)].' ';
        $this->_put($s.']');
        $this->_put('endobj');
        $this->_newobj();
        $s = '<</Type /FontDescriptor /FontName /'.$name;
        foreach($font['desc'] as $kd=>$v)
            $s .= ' /'.$kd.' '.$v;
        $this->_put($s.'>>');
        $this->_put('endobj');
    }
}

protected function _putimages()
{
    foreach(array_keys($this->images) as $file)
    {
        $this->_putimage($this->images[$file]);
        unset($this->images[$file]['data']);
    }
}

protected function _putimage(&$info)
{
    $this->_newobj();
    $info['n'] = $this->n;
    $this->_put('<</Type /XObject /Subtype /Image /Width '.$info['w'].' /Height '.$info['h'].' /ColorSpace /'.$info['cs']);
    $this->_put('/BitsPerComponent '.$info['bpc']);
    if(isset($info['f']))
        $this->_put('/Filter /'.$info['f']);
    $this->_put('/Length '.strlen($info['data']).'>>');
    $this->_putstream($info['data']);
    $this->_put('endobj');
}

protected function _putresourcedict()
{
    $this->_out('/ProcSet [/PDF /Text /ImageB /ImageC /ImageI]');
    $this->_out('/Font <<');
    foreach($this->fonts as $font)
        $this->_out('/F'.$font['i'].' '.$font['n'].' 0 R');
    $this->_out('>>');
    $this->_out('/XObject <<');
    foreach($this->images as $image)
        $this->_out('/I'.$image['i'].' '.$image['n'].' 0 R');
    $this->_out('>>');
}

protected function _putresources()
{
    $this->_putfonts();
    $this->_putimages();
    $this->offsets[2] = strlen($this->buffer);
    $this->_out('2 0 obj');
    $this->_put('<<');
    $this->_putresourcedict();
    $this->_put('>>');
    $this->_out('endobj');
}

protected function _putinfo()
{
    $this->metadata['Producer'] = 'FPDF '.FPDF_VERSION;
    foreach($this->metadata as $key=>$value)
        $this->_out('/'.$key.' '.$this->_textstring($value));
}

protected function _putcatalog()
{
    $n = $this->PageInfo[1]['obj'] ?? 3;
    $this->_put('/Type /Catalog');
    $this->_put('/Pages 1 0 R');
    if($this->ZoomMode=='fullpage')
        $this->_put('/OpenAction ['.$n.' 0 R /Fit]');
    elseif($this->ZoomMode=='fullwidth')
        $this->_put('/OpenAction ['.$n.' 0 R /FitH null]');
    elseif($this->ZoomMode=='real')
        $this->_put('/OpenAction ['.$n.' 0 R /XYZ null null 1]');
    elseif(!is_string($this->ZoomMode))
        $this->_put('/OpenAction ['.$n.' 0 R /XYZ null null '.sprintf('%.2F',$this->ZoomMode/100).']');
    if($this->LayoutMode=='single')
        $this->_put('/PageLayout /SinglePage');
    elseif($this->LayoutMode=='continuous')
        $this->_put('/PageLayout /OneColumn');
    elseif($this->LayoutMode=='two')
        $this->_put('/PageLayout /TwoColumnLeft');
}

protected function _parsejpg($file)
{
    $a = getimagesize($file);
    if(!$a)
        $this->Error('Missing or incorrect image file: '.$file);
    if($a[2]!=2)
        $this->Error('Not a JPEG file: '.$file);
    if(!isset($a['channels']) || $a['channels']==3)
        $colspace = 'DeviceRGB';
    elseif($a['channels']==4)
        $colspace = 'DeviceCMYK';
    else
        $colspace = 'DeviceGray';
    $bpc = isset($a['bits']) ? $a['bits'] : 8;
    $data = file_get_contents($file);
    return array('w'=>$a[0], 'h'=>$a[1], 'cs'=>$colspace, 'bpc'=>$bpc, 'f'=>'DCTDecode', 'data'=>$data);
}

protected function _parsepng($file)
{
    $f = fopen($file,'rb');
    if(!$f)
        $this->Error('Can\'t open image file: '.$file);
    $info = $this->_parsepngstream($f,$file);
    fclose($f);
    return $info;
}

protected function _parsepngstream($f, $file)
{
    if($this->_readstream($f,8)!=chr(137).'PNG'.chr(13).chr(10).chr(26).chr(10))
        $this->Error('Not a PNG file: '.$file);

    $this->_readstream($f,4);
    if($this->_readstream($f,4)!='IHDR')
        $this->Error('Incorrect PNG file: '.$file);
    $w = $this->_readint($f);
    $h = $this->_readint($f);
    $bpc = ord($this->_readstream($f,1));
    if($bpc>8)
        $this->Error('16-bit depth not supported: '.$file);
    $ct = ord($this->_readstream($f,1));
    if($ct==0 || $ct==4)
        $colspace = 'DeviceGray';
    elseif($ct==2 || $ct==6)
        $colspace = 'DeviceRGB';
    elseif($ct==3)
        $colspace = 'Indexed';
    else
        $this->Error('Unknown color type: '.$file);
    if(ord($this->_readstream($f,1))!=0)
        $this->Error('Unknown compression method: '.$file);
    if(ord($this->_readstream($f,1))!=0)
        $this->Error('Unknown filter method: '.$file);
    if(ord($this->_readstream($f,1))!=0)
        $this->Error('Interlacing not supported: '.$file);
    $this->_readstream($f,4);

    $pal = '';
    $trns = '';
    $data = '';
    do
    {
        $n = $this->_readint($f);
        $type = $this->_readstream($f,4);
        if($type=='PLTE')
        {
            $pal = $this->_readstream($f,$n);
            $this->_readstream($f,4);
        }
        elseif($type=='tRNS')
        {
            $t = $this->_readstream($f,$n);
            if($ct==0)
                $trns = array(ord(substr($t,1,1)));
            elseif($ct==2)
                $trns = array(ord(substr($t,1,1)), ord(substr($t,3,1)), ord(substr($t,5,1)));
            else
                $trns = array(ord(substr($t,1,1)));
            $this->_readstream($f,4);
        }
        elseif($type=='IDAT')
        {
            $data .= $this->_readstream($f,$n);
            $this->_readstream($f,4);
        }
        elseif($type=='IEND')
            break;
        else
            $this->_readstream($f,$n+4);
    }
    while($n);

    if($colspace=='Indexed' && empty($pal))
        $this->Error('Missing palette in '.$file);
    $info = array('w'=>$w, 'h'=>$h, 'cs'=>$colspace, 'bpc'=>$bpc, 'f'=>'FlateDecode', 'pal'=>$pal, 'trns'=>$trns, 'data'=>$data);
    return $info;
}

protected function _parsegif($file)
{
    if(!function_exists('imagepng'))
        $this->Error('GD extension is required for GIF support');
    $im = imagecreatefromgif($file);
    if(!$im)
        $this->Error('Missing or incorrect image file: '.$file);
    imageinterlace($im,0);
    $f = @fopen('php://temp','rb+');
    if($f)
    {
        ob_start();
        imagepng($im);
        $data = ob_get_clean();
        imagedestroy($im);
        fwrite($f,$data);
        rewind($f);
        $info = $this->_parsepngstream($f,$file);
        fclose($f);
    }
    else
    {
        $tmp = tempnam('.','gif');
        if(!$tmp)
            $this->Error('Unable to create a temporary file');
        imagepng($im,$tmp);
        imagedestroy($im);
        $info = $this->_parsepng($tmp);
        unlink($tmp);
    }
    return $info;
}

protected function _readstream($f, $n)
{
    $res = '';
    while($n>0 && !feof($f))
    {
        $s = fread($f,$n);
        if($s===false)
            $this->Error('Error while reading stream');
        $n -= strlen($s);
        $res .= $s;
    }
    if($n>0)
        $this->Error('Unexpected end of stream');
    return $res;
}

protected function _readint($f)
{
    $a = unpack('Ni',$this->_readstream($f,4));
    return $a['i'];
}

protected function _dounderline($x, $y, $txt)
{
    $up = $this->CurrentFont['up'];
    $ut = $this->CurrentFont['ut'];
    $w = $this->GetStringWidth($txt)+$this->ws*substr_count($txt,' ');
    return sprintf('%.2F %.2F %.2F %.2F re f',$x*$this->k,($this->h-($y-$up/1000*$this->FontSize))*$this->k,$w*$this->k,-$ut/1000*$this->FontSizePt);
}

function Link($x, $y, $w, $h, $link)
{
    $this->PageLinks[$this->page][] = array($x*$this->k, $this->hPt-$y*$this->k-$h*$this->k, $w*$this->k, $h*$this->k, $link);
}

function AcceptPageBreak()
{
    return $this->AutoPageBreak;
}
}
}
?>