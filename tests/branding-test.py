"""Verify the settings logo and small/large YOOtheme SVG presentation."""
import pathlib, xml.etree.ElementTree as ET
root=pathlib.Path('yt-forms')
brand=pathlib.Path('branding/icon.svg')
assert (root/'assets/brand.svg').read_bytes()==brand.read_bytes()
source=ET.parse(brand).getroot()
for element in ('form','contact','field'):
    for size, name in ((30,'icon.svg'),(20,'iconSmall.svg')):
        filename=name if element=='field' else ('form-logo.svg' if size==30 else 'form-logo-small.svg')
        svg=ET.parse(root/'elements'/element/'images'/filename).getroot()
        assert svg.attrib['width']==svg.attrib['height']==str(size) or element=='field'
        for node in svg:
            assert node.attrib['fill']=='none' and node.attrib['stroke']=='#444'
            assert 'stroke-width' in node.attrib
        if element!='field':
            assert [n.tag for n in svg]==[n.tag for n in source]
            paint={'fill','stroke','stroke-width','stroke-linecap','stroke-linejoin'}
            assert [{k:v for k,v in n.attrib.items() if k not in paint} for n in svg]==[n.attrib for n in source]
print('PASS bundled settings logo, large/small builder logo geometry and explicit child paint')
