exec(open('' + __import__('os').path.dirname(__import__('os').path.abspath(__file__)) + '/lib_head.py').read())
sc.view_settings.look = 'AgX - Medium High Contrast'
oak, ob = mat('oak', (0.4, 0.25, 0.14), 0.5)
noise_color(oak, ob, (0.28, 0.16, 0.08), (0.5, 0.33, 0.18), scale=(0.6, 30, 1), nscale=4, bump=0.03, rough_var=(0.35, 0.6))
wallm, wb = mat('wall', (0.75, 0.72, 0.68), 0.9)
noise_color(wallm, wb, (0.62, 0.6, 0.56), (0.7, 0.68, 0.64), nscale=60, bump=0.03)
white, _ = mat('white', (0.85, 0.85, 0.83), 0.35)
batt, _ = mat('batt', (0.05, 0.055, 0.06), 0.38, 0.3, coat=0.4)
rubber, _ = mat('rubber', (0.012, 0.012, 0.012), 0.75)
led, _ = mat('led', (0, 0, 0), 0.4, emit=(1.0, 0.68, 0.0), estr=8.0)
pot, _ = mat('pot', (0.55, 0.42, 0.32), 0.8)
leaf, lb = mat('leaf', (0.05, 0.12, 0.03), 0.5)
noise_color(leaf, lb, (0.03, 0.08, 0.02), (0.12, 0.22, 0.06), nscale=3)
skirt, _ = mat('skirt', (0.8, 0.8, 0.78), 0.4)

box('floor', (0, -2, -0.02), (8, 6, 0.04), oak)
for i in range(-20, 21):
    box('fj', (i * 0.19, -2, 0.0003), (0.003, 6, 0.001), rubber)
box('wall', (0, 0.1, 1.5), (8, 0.2, 3), wallm)
box('skirting', (0, -0.005, 0.04), (8, 0.012, 0.08), skirt, bevel=0.003)
# wall socket (neutral, Dutch style)
box('socket', (0.55, -0.012, 0.32), (0.085, 0.02, 0.085), white, bevel=0.01)
bpy.ops.mesh.primitive_cylinder_add(radius=0.03, depth=0.03, location=(0.55, -0.03, 0.32), rotation=(math.pi/2, 0, 0))
bpy.context.active_object.data.materials.append(white)
# plug in socket
bpy.ops.mesh.primitive_cylinder_add(radius=0.022, depth=0.05, location=(0.55, -0.06, 0.32), rotation=(math.pi/2, 0, 0))
bpy.context.active_object.data.materials.append(rubber)
# cable: curve from plug down to battery side
cu = bpy.data.curves.new('cable', 'CURVE'); cu.dimensions = '3D'; cu.bevel_depth = 0.006; cu.bevel_resolution = 3
sp = cu.splines.new('BEZIER'); sp.bezier_points.add(2)
pts = [(0.55, -0.09, 0.32), (0.5, -0.14, 0.02), (0.34, -0.2, 0.15)]
for bp, p in zip(sp.bezier_points, pts):
    bp.co = p; bp.handle_left_type = bp.handle_right_type = 'AUTO'
co = bpy.data.objects.new('cable', cu); bpy.context.collection.objects.link(co); co.data.materials.append(rubber)
# plug-in battery: rounded box with handle and amber light strip
BX = 0.05
b = box('pbatt', (BX, -0.24, 0.27), (0.5, 0.26, 0.5), batt, bevel=0.04, segs=6)
box('pbatt_top', (BX, -0.24, 0.525), (0.46, 0.22, 0.02), rubber, bevel=0.008)
box('handle', (BX, -0.24, 0.585), (0.3, 0.05, 0.03), batt, bevel=0.012)
for hx in (-0.13, 0.13):
    box('hpost', (BX + hx, -0.24, 0.555), (0.04, 0.05, 0.06), batt, bevel=0.01)
box('ledstrip', (BX, -0.371, 0.42), (0.3, 0.004, 0.008), led, bevel=0.002)
box('feet', (BX, -0.24, 0.012), (0.44, 0.2, 0.024), rubber, bevel=0.006)
w = bpy.data.worlds.new('w'); sc.world = w; w.use_nodes = True
w.node_tree.nodes['Background'].inputs['Color'].default_value = (0.6, 0.7, 0.85, 1)
w.node_tree.nodes['Background'].inputs['Strength'].default_value = 0.25
bpy.ops.object.light_add(type='SUN', location=(0, 0, 3))
S = bpy.context.active_object; S.data.energy = 3.2; S.data.color = (1.0, 0.82, 0.62); S.data.angle = math.radians(2)
S.rotation_euler = (math.radians(55), 0, math.radians(-125))
bpy.ops.object.light_add(type='AREA', location=(-1.5, -2.5, 1.6))
A = bpy.context.active_object; A.data.energy = 120; A.data.size = 2.5; A.data.color = (0.85, 0.9, 1.0)
A.rotation_euler = (math.radians(70), 0, math.radians(-35))
# window light pattern: blocker with window-shaped hole is complex; use a gobo plane
bpy.ops.object.camera_add(location=(-0.05, -2.2, 0.55))
cam = bpy.context.active_object; cam.data.lens = 40
cam.data.dof.use_dof = True; cam.data.dof.focus_distance = 1.95; cam.data.dof.aperture_fstop = 2.2
cam.rotation_euler = (math.radians(83), 0, math.radians(-3))
sc.camera = cam
sc.render.filepath = OUT; sc.render.image_settings.file_format = 'PNG'
bpy.ops.render.render(write_still=True)
