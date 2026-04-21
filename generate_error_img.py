import sys
import subprocess
try:
    from PIL import Image, ImageDraw, ImageFont
except ImportError:
    subprocess.check_call([sys.executable, "-m", "pip", "install", "Pillow"])
    from PIL import Image, ImageDraw, ImageFont

# Create a dark dashboard background
width, height = 1200, 800
img = Image.new('RGB', (width, height), color=(44, 47, 51))
draw = ImageDraw.Draw(img)

# Try to get a default font or load Arial (Windows)
try:
    font_large = ImageFont.truetype("arialbd.ttf", 55)
    font_medium = ImageFont.truetype("arialbd.ttf", 35)
    font_small = ImageFont.truetype("arial.ttf", 25)
except IOError:
    font_large = ImageFont.load_default()
    font_medium = ImageFont.load_default()
    font_small = ImageFont.load_default()

# Draw Top Bar
draw.rectangle([(0, 0), (width, 80)], fill=(35, 39, 42))
draw.text((20, 20), "Legacy POS v4.2", fill=(255, 255, 255), font=font_medium)
draw.text((width - 450, 15), "STATUS: OFFLINE", fill=(237, 66, 69), font=font_large)

# Draw Dashboard Grid (Tables)
table_num = 1
for x in range(50, 1150, 230):
    for y in range(120, 750, 180):
        # Draw table block
        draw.rectangle([(x, y), (x+180, y+140)], fill=(79, 84, 92), outline=(100, 100, 100), width=3)
        draw.text((x+20, y+20), f"Table {table_num}", fill=(255, 255, 255), font=font_small)
        draw.text((x+20, y+60), "Order: Pending", fill=(200, 200, 200), font=font_small)
        table_num += 1

# Overlap Multiple Error Popups
# Error 1
draw.rectangle([(250, 200), (950, 400)], fill=(237, 66, 69), outline=(255, 255, 255), width=6)
draw.text((280, 230), "⚠️ CRITICAL ERROR 502", fill=(255, 255, 255), font=font_large)
draw.text((280, 310), "Zomato Sync Failed. Network unreachable.", fill=(255, 255, 255), font=font_medium)

# Error 2
draw.rectangle([(100, 480), (700, 680)], fill=(254, 231, 92), outline=(0, 0, 0), width=6)
draw.text((130, 510), "⚠️ PAYMENT GATEWAY TIMEOUT", fill=(0, 0, 0), font=font_medium)
draw.text((130, 580), "Card machine disconnected.", fill=(0, 0, 0), font=font_medium)
draw.text((130, 630), "Please reset terminal visually.", fill=(0, 0, 0), font=font_small)

# Error 3
draw.rectangle([(700, 450), (1150, 620)], fill=(30, 30, 30), outline=(237, 66, 69), width=8)
draw.text((720, 480), "SYSTEM CRASH...", fill=(237, 66, 69), font=font_medium)
draw.text((720, 550), "Memory limits exceeded.", fill=(255, 255, 255), font=font_small)

img.save('error_dashboard_canva.png')
