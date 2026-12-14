exec(open(__import__('os').path.join(__import__('os').path.dirname(__import__('os').path.abspath(__file__)), 'lib_head.py')).read())
import random
random.seed(11)
sc.view_settings.look = 'AgX - Medium High Contrast'
sc.view_settings.exposure = -0.2

# ---------- materials ----------
concrete, cb = mat('concrete', (0.55, 0.53, 0.5), 0.85)
noise_color(concrete, cb, (0.42, 0.40, 0.37), (0.58, 0.56, 0.52), nscale=25, bump=0.05)
anthr, ab = mat('anthr', (0.05, 0.05, 0.055), 0.8)
noise_color(anthr, ab, (0.035, 0.035, 0.038), (0.07, 0.07, 0.075), nscale=30, bump=0.04)
wood, wb = mat('wood', (0.25, 0.12, 0.05), 0.55)
noise_color(wood, wb, (0.16, 0.075, 0.03), (0.36, 0.18, 0.08), scale=(30, 30, 0.5), nscale=6, bump=0.05, rough_var=(0.45, 0.7))
render2, rb2 = mat('render2', (0.15, 0.15, 0.15), 0.85)
noise_color(render2, rb2, (0.1, 0.1, 0.1), (0.17, 0.165, 0.16), nscale=30, bump=0.05)
backing, _ = mat('backing', (0.01, 0.01, 0.01), 0.9)
glow, _ = mat('glow', (0, 0, 0), 0.2, emit=(1.0, 0.6, 0.3), estr=1.1)
glow2, _ = mat('glow2', (0, 0, 0), 0.2, emit=(1.0, 0.66, 0.4), estr=0.6)
alu, _ = mat('alu', (0.015, 0.015, 0.017), 0.35, 0.8)
slab, sb = mat('slab', (0.3, 0.29, 0.28), 0.45)
noise_color(slab, sb, (0.18, 0.175, 0.17), (0.32, 0.31, 0.3), nscale=10, bump=0.04, rough_var=(0.2, 0.6))
joint, _ = mat('joint', (0.02, 0.02, 0.02), 0.9)
lawn, lwb = mat('lawn', (0.05, 0.12, 0.03), 0.9)
noise_color(lawn, lwb, (0.02, 0.05, 0.012), (0.06, 0.13, 0.03), nscale=60, bump=0.3)
leaf, lb = mat('leaf', (0.04, 0.1, 0.03), 0.6)
noise_color(leaf, lb, (0.015, 0.045, 0.01), (0.06, 0.14, 0.03), nscale=18, bump=0.4)
leaf2, lb2 = mat('leaf2', (0.08, 0.12, 0.04), 0.6)
noise_color(leaf2, lb2, (0.04, 0.07, 0.02), (0.12, 0.17, 0.06), nscale=14, bump=0.4)
bark, _ = mat('bark', (0.08, 0.06, 0.05), 0.9)
batt, _ = mat('batt', (0.06, 0.062, 0.068), 0.3, 0.6, coat=0.4)
batt_dark, _ = mat('batt_dark', (0.01, 0.01, 0.012), 0.6)
glassfront, _ = mat('glassfront', (0.004, 0.004, 0.005), 0.06, 0.0, coat=1.0)
copper, _ = mat('copper', (0.75, 0.42, 0.22), 0.3, 1.0)
led, _ = mat('led', (0, 0, 0), 0.4, emit=(1.0, 0.68, 0.0), estr=10.0)
ledw, _ = mat('ledw', (0, 0, 0), 0.4, emit=(0.9, 0.95, 1.0), estr=4.0)
lampbody, _ = mat('lampbody', (0.02, 0.02, 0.02), 0.4, 0.7)
pot, _ = mat('pot', (0.06, 0.06, 0.06), 0.7)
soil, _ = mat('soil', (0.02, 0.015, 0.01), 1.0)
gravel, gb = mat('gravel', (0.3, 0.3, 0.3), 0.9)
noise_color(gravel, gb, (0.12, 0.12, 0.12), (0.35, 0.34, 0.33), nscale=300, bump=0.5)


def spot(loc, energy, rot=(math.pi, 0, 0), size=50, color=(1.0, 0.72, 0.42)):
    bpy.ops.object.light_add(type='SPOT', location=loc)
    L = bpy.context.active_object
    L.data.energy = energy; L.data.color = color
    L.data.spot_size = math.radians(size); L.data.spot_blend = 0.7; L.data.shadow_soft_size = 0.03
    L.rotation_euler = rot
    return L


def shrub(loc, r, m, squash=1.0, seed=0):
    bpy.ops.mesh.primitive_ico_sphere_add(subdivisions=4, radius=r, location=loc)
    o = bpy.context.active_object
    o.scale = (1, 1, squash)
    tx = bpy.data.textures.new('n%d' % seed, 'CLOUDS'); tx.noise_scale = r * 0.35
    d = o.modifiers.new('d', 'DISPLACE'); d.texture = tx; d.strength = r * 0.25
    o.data.materials.append(m)
    for p in o.data.polygons: p.use_smooth = True
    return o


# ---------- ground ----------
box('lawn', (0, -8, -0.06), (40, 20, 0.1), lawn)
box('terrace', (0.5, -2.4, -0.01), (13, 4.6, 0.04), slab)
for i in range(-12, 14):
    box('jx', (i * 0.6 + 0.2, -2.4, 0.01), (0.006, 4.6, 0.004), joint)
for j in range(0, 8):
    box('jy', (0.5, -0.1 - j * 0.6, 0.01), (13, 0.006, 0.004), joint)
# path to the door
box('path', (-0.1, -7.5, -0.005), (1.6, 6, 0.04), slab)
for j in range(10):
    box('pj', (-0.1, -4.8 - j * 0.6, 0.016), (1.6, 0.006, 0.004), joint)
# gravel borders along the facade
box('grav_l', (-4.2, -0.45, 0.0), (5.0, 0.9, 0.05), gravel)

# ---------- house ----------
# two-storey block left
box('blk_l', (-4.4, 0.5, 3.3), (6.4, 1.0, 6.6), concrete)
box('win_l', (-4.1, -0.005, 1.4), (4.2, 0.02, 2.3), glow)
for xx in (-6.2, -4.1, -2.0):
    box('wf', (xx, -0.03, 1.4), (0.06, 0.06, 2.3), alu)
for zz in (0.25, 2.55):
    box('wfh', (-4.1, -0.03, zz), (4.26, 0.06, 0.06), alu)
box('win_up', (-4.1, -0.005, 4.6), (4.2, 0.02, 1.2), glow2)
for xx in (-6.2, -5.15, -4.1, -3.05, -2.0):
    box('wfu', (xx, -0.03, 4.6), (0.05, 0.06, 1.2), alu)
box('roof_l', (-4.4, 0.3, 6.65), (6.8, 1.6, 0.18), anthr)
# entrance recess with wood cladding
box('ent_back', (0.0, 1.3, 1.7), (2.4, 0.2, 3.4), backing)
x = -1.18
while x < 1.18:
    box('eslat', (x + 0.02, 1.18, 1.7), (0.04, 0.04, 3.4), wood, bevel=0.003, segs=2)
    x += 0.062
box('door', (-0.2, 1.14, 1.3), (1.1, 0.06, 2.6), wood, bevel=0.01)
box('door_handle', (0.22, 1.1, 1.15), (0.03, 0.04, 0.9), alu)
box('sidelight', (0.72, 1.13, 1.3), (0.32, 0.03, 2.6), glow)
box('ent_side_l', (-1.25, 0.6, 1.7), (0.1, 1.4, 3.4), concrete)
box('ent_side_r', (1.25, 0.6, 1.7), (0.1, 1.4, 3.4), anthr)
# cantilever canopy
box('canopy', (0.4, -0.5, 3.45), (4.6, 3.6, 0.28), anthr, bevel=0.01)
for lx in (-0.9, 0.4, 1.7):
    for ly in (-1.6, -0.2):
        spot((lx, ly, 3.3), 110, size=70)
        box('dl', (lx, ly, 3.305), (0.09, 0.09, 0.006), glow)
# steps
for k in range(2):
    box('step', (0.0, -0.5 - k * 0.45, 0.06 - k * 0.0), (2.6 - k * 0.0, 0.45, 0.12 + 0.12 * (1 - k)), slab)
# single-storey wing right, dark render, where the battery lives
box('wing', (4.6, 0.5, 1.75), (6.6, 1.0, 3.5), render2)
box('wing_roof', (4.6, 0.35, 3.55), (6.9, 1.4, 0.16), anthr)
# vertical wood panel on the far right of the wing
box('wpback', (6.9, -0.01, 1.75), (2.2, 0.02, 3.5), backing)
x = 5.8
while x < 8.0:
    box('wslat', (x + 0.02, -0.04, 1.75), (0.045, 0.05, 3.5), wood, bevel=0.004, segs=2)
    x += 0.066
# small high window strip in the wing


# ---------- battery (neutral, no branding) ----------
BX, BY = 3.05, -0.13
W, D = 0.76, 0.26
box('plinth', (BX, BY + 0.01, 0.05), (W - 0.06, D - 0.04, 0.1), batt_dark, bevel=0.01)
z = 0.1
for i in range(3):
    h = 0.37
    box('module', (BX, BY, z + h / 2), (W, D, h - 0.008), batt, bevel=0.018, segs=4)
    box('groove', (BX, BY - D / 2 - 0.0005, z + h - 0.03), (W - 0.08, 0.002, 0.004), batt_dark)
    z += h
h = 0.56
box('top', (BX, BY, z + h / 2), (W, D, h - 0.008), batt, bevel=0.02, segs=4)
box('topglass', (BX, BY - D / 2 - 0.002, z + h / 2 + 0.03), (W - 0.06, 0.004, h - 0.14), glassfront, bevel=0.006)
box('copper', (BX, BY - D / 2 - 0.004, z + 0.055), (W - 0.06, 0.004, 0.012), copper, bevel=0.002)
box('ledbar', (BX, BY - D / 2 - 0.007, z + 0.09), (W - 0.3, 0.004, 0.005), led, bevel=0.0015)
box('status', (BX + W / 2 - 0.08, BY - D / 2 - 0.006, z + h - 0.09), (0.03, 0.004, 0.006), ledw)
# wall lights either side of the battery (up/down)
for lx in (BX - 0.95, BX + 0.95):
    bpy.ops.mesh.primitive_cylinder_add(radius=0.045, depth=0.26, location=(lx, -0.06, 2.3))
    bpy.context.active_object.data.materials.append(lampbody)
    spot((lx, -0.06, 2.47), 160, rot=(math.pi - math.radians(6), 0, 0), size=34)
    spot((lx, -0.06, 2.13), 160, rot=(math.radians(6), 0, 0), size=34)

bpy.ops.object.light_add(type='AREA', location=(BX - 1.2, -2.0, 1.3))
KL = bpy.context.active_object; KL.data.energy = 60; KL.data.size = 1.0; KL.data.color = (1.0, 0.75, 0.5)
KL.rotation_euler = (math.radians(80), 0, math.radians(-30))
# ---------- garden ----------
# boxwood balls along the left window
for i, xx in enumerate((-6.0, -5.1, -4.2, -3.3, -2.4)):
    shrub((xx + random.uniform(-0.1, 0.1), -0.5, 0.33), 0.38 + random.uniform(-0.05, 0.05), leaf, 0.9, seed=i)
# low hedge strip right of the steps
for i in range(5):
    shrub((1.65 + i * 0.32, -0.75, 0.25), 0.3, leaf2, 0.8, seed=20 + i)
# planter with shrub next to the battery
box('pot', (BX + 1.6, -0.4, 0.35), (0.7, 0.7, 0.7), pot, bevel=0.01)
shrub((BX + 1.6, -0.4, 0.95), 0.42, leaf, 1.1, seed=30)
# multi-stem tree front right
TX, TY = 5.0, -2.6
for k in range(4):
    a = k * 1.6
    bpy.ops.mesh.primitive_cylinder_add(radius=0.04, depth=2.6, location=(TX + 0.15 * math.cos(a), TY + 0.15 * math.sin(a), 1.3),
                                        rotation=(0.12 * math.sin(a), 0.12 * math.cos(a), 0))
    bpy.context.active_object.data.materials.append(bark)
for k in range(9):
    shrub((TX + random.uniform(-0.9, 0.9), TY + random.uniform(-0.6, 0.6), random.uniform(2.6, 3.6)), random.uniform(0.55, 0.85), leaf2, 0.8, seed=40 + k)
spot((TX - 0.6, TY - 0.6, 0.1), 260, rot=(math.radians(-15), math.radians(-12), 0), size=60, color=(1.0, 0.8, 0.55))
# foreground planting
for k in range(4):
    shrub((3.0 + k * 0.7, -4.6 + random.uniform(-0.2, 0.2), 0.25), 0.4, leaf, 0.7, seed=100 + k)
box('bed', (4.0, -4.6, 0.02), (3.4, 1.2, 0.06), soil)
# shrubs in the lawn on the left foreground
for k in range(3):
    shrub((-4.0 + k * 0.9, -4.3 + random.uniform(-0.2, 0.2), 0.3), 0.45, leaf2, 0.75, seed=60 + k)
# background trees behind the house (silhouettes)
for k in range(8):
    shrub((random.uniform(1.5, 9.0), random.uniform(5, 9), random.uniform(4.0, 6.5)), random.uniform(1.2, 2.0), leaf, 1.0, seed=80 + k)

# ---------- dusk sky ----------
w = bpy.data.worlds.new('dusk'); sc.world = w; w.use_nodes = True
nt = w.node_tree
bg = nt.nodes['Background']
tc = nt.nodes.new('ShaderNodeTexCoord')
sep = nt.nodes.new('ShaderNodeSeparateXYZ')
cr = nt.nodes.new('ShaderNodeValToRGB')
cr.color_ramp.elements[0].position = 0.0; cr.color_ramp.elements[0].color = (0.55, 0.32, 0.2, 1)
cr.color_ramp.elements[1].position = 0.45; cr.color_ramp.elements[1].color = (0.03, 0.06, 0.16, 1)
e = cr.color_ramp.elements.new(0.12); e.color = (0.32, 0.26, 0.34, 1)
nt.links.new(tc.outputs['Generated'], sep.inputs['Vector'])
nt.links.new(sep.outputs['Z'], cr.inputs['Fac'])
nt.links.new(cr.outputs['Color'], bg.inputs['Color'])
bg.inputs['Strength'].default_value = 0.7
# soft cool fill
bpy.ops.object.light_add(type='AREA', location=(0.5, -9, 6))
F = bpy.context.active_object; F.data.energy = 250; F.data.size = 10; F.data.color = (0.6, 0.68, 1.0)
F.rotation_euler = (math.radians(55), 0, 0)

# ---------- camera ----------
bpy.ops.object.camera_add(location=(0.9, -7.6, 1.3))
cam = bpy.context.active_object
cam.data.lens = 26
cam.data.dof.use_dof = True; cam.data.dof.focus_distance = 7.5; cam.data.dof.aperture_fstop = 5.6
cam.rotation_euler = (math.radians(94), 0, math.radians(-4))
sc.camera = cam
sc.render.filepath = OUT; sc.render.image_settings.file_format = 'PNG'
bpy.ops.render.render(write_still=True)
print('done')
