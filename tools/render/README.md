# Eigen sfeerbeelden (3D-render)

De hero-achtergrond en de kennisbankfoto's met een batterij zijn zelf gemaakt met Blender (bpy), zonder merk of logo, en dus rechtenvrij.

    uv venv -p 3.13 /tmp/bl && VIRTUAL_ENV=/tmp/bl uv pip install bpy
    /tmp/bl/bin/python scene.py -- 2400 96 final.png        # avondscène: hero, kennis-thuis-avond, kennis-omvormer (uitsnede)
    /tmp/bl/bin/python close.py -- 1600 64 close-final.png  # close-up: kennis-batterij-standen
    /tmp/bl/bin/python plug.py  -- 1600 64 plug-final.png   # stekkerbatterij: kennis-stekkerbatterij

Hero (sinds 14-12-2026): house.py -- 2400 96 house-final.png, helderheid x1.35, contrast x1.05, crop (0,40,2400,1300) naar 1920x1008 en 1200x630.
Uitsnedes oude avondscène: kennis-omvormer = crop (780,420,2180,1207) naar 1600x900.
