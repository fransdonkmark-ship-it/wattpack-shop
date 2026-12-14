import bpy, math, sys, random
from mathutils import Vector

argv = sys.argv[sys.argv.index('--') + 1:] if '--' in sys.argv else []
RES_X = int(argv[0]) if argv else 960
SAMPLES = int(argv[1]) if len(argv) > 1 else 32
OUT = argv[2] if len(argv) > 2 else '/tmp/render/test.png'

random.seed(7)
bpy.ops.wm.read_factory_settings(use_empty=True)
sc = bpy.context.scene
sc.render.engine = 'CYCLES'
sc.cycles.device = 'CPU'
sc.cycles.samples = SAMPLES
sc.cycles.use_denoising = True
sc.render.resolution_x = RES_X
sc.render.resolution_y = int(RES_X * 9 / 16)
sc.render.film_transparent = False
sc.view_settings.view_transform = 'AgX'
sc.view_settings.look = 'AgX - Medium High Contrast'
sc.view_settings.exposure = 0.0


def mat(name, color, rough=0.5, metal=0.0, emit=None, estr=0.0, coat=0.0):
    m = bpy.data.materials.new(name)
    m.use_nodes = True
    b = m.node_tree.nodes['Principled BSDF']
    b.inputs['Base Color'].default_value = (*color, 1)
    b.inputs['Roughness'].default_value = rough
    b.inputs['Metallic'].default_value = metal
    if coat:
        b.inputs['Coat Weight'].default_value = coat
    if emit:
        b.inputs['Emission Color'].default_value = (*emit, 1)
        b.inputs['Emission Strength'].default_value = estr
    return m, b


def noise_color(m, b, c1, c2, scale=(1, 1, 1), nscale=5.0, detail=8.0, bump=0.0, rough_var=None):
    nt = m.node_tree
    tc = nt.nodes.new('ShaderNodeTexCoord')
    mp = nt.nodes.new('ShaderNodeMapping')
    mp.inputs['Scale'].default_value = scale
    nz = nt.nodes.new('ShaderNodeTexNoise')
    nz.inputs['Scale'].default_value = nscale
    nz.inputs['Detail'].default_value = detail
    cr = nt.nodes.new('ShaderNodeValToRGB')
    cr.color_ramp.elements[0].color = (*c1, 1)
    cr.color_ramp.elements[1].color = (*c2, 1)
    nt.links.new(tc.outputs['Object'], mp.inputs['Vector'])
    nt.links.new(mp.outputs['Vector'], nz.inputs['Vector'])
    nt.links.new(nz.outputs['Fac'], cr.inputs['Fac'])
    nt.links.new(cr.outputs['Color'], b.inputs['Base Color'])
    if bump:
        bp = nt.nodes.new('ShaderNodeBump')
        bp.inputs['Strength'].default_value = bump
        nt.links.new(nz.outputs['Fac'], bp.inputs['Height'])
        nt.links.new(bp.outputs['Normal'], b.inputs['Normal'])
    if rough_var:
        rr = nt.nodes.new('ShaderNodeMapRange')
        rr.inputs['To Min'].default_value = rough_var[0]
        rr.inputs['To Max'].default_value = rough_var[1]
        nt.links.new(nz.outputs['Fac'], rr.inputs['Value'])
        nt.links.new(rr.outputs['Result'], b.inputs['Roughness'])


def box(name, loc, size, material, bevel=0.0, segs=3):
    bpy.ops.mesh.primitive_cube_add(location=loc)
    o = bpy.context.active_object
    o.name = name
    o.scale = (size[0] / 2, size[1] / 2, size[2] / 2)
    bpy.ops.object.transform_apply(scale=True)
    if bevel:
        mod = o.modifiers.new('bv', 'BEVEL')
        mod.width = bevel
        mod.segments = segs
        mod.limit_method = 'ANGLE'
    o.data.materials.append(material)
    for p in o.data.polygons:
        p.use_smooth = True
    return o


# ---------- materials ----------
plaster, pb = mat('plaster', (0.16, 0.15, 0.14), 0.85)
noise_color(plaster, pb, (0.12, 0.115, 0.11), (0.2, 0.19, 0.175), nscale=40, bump=0.08)
wood, wb = mat('wood', (0.25, 0.12, 0.05), 0.55)
noise_color(wood, wb, (0.13, 0.06, 0.025), (0.32, 0.16, 0.07), scale=(30, 30, 0.6), nscale=6, bump=0.05, rough_var=(0.45, 0.7))
backing, _ = mat('backing', (0.01, 0.01, 0.01), 0.9)
floor_m, fb = mat('floor', (0.2, 0.2, 0.2), 0.3)
noise_color(floor_m, fb, (0.07, 0.07, 0.07), (0.17, 0.165, 0.16), nscale=12, bump=0.05, rough_var=(0.12, 0.55))
joint, _ = mat('joint', (0.02, 0.02, 0.02), 0.9)
alu, _ = mat('alu', (0.02, 0.02, 0.022), 0.35, 0.8)
glass_in, _ = mat('glass_in', (0.0, 0.0, 0.0), 0.1, emit=(1.0, 0.6, 0.3), estr=0.32)
batt, bb = mat('batt', (0.035, 0.037, 0.04), 0.32, 0.55, coat=0.3)
batt_dark, _ = mat('batt_dark', (0.01, 0.01, 0.012), 0.6)
glassfront, _ = mat('glassfront', (0.004, 0.004, 0.005), 0.06, 0.0, coat=1.0)
glassfront.node_tree.nodes['Principled BSDF'].inputs['Transmission Weight'].default_value = 0.0
winglass, wg = mat('winglass', (0.9, 0.9, 0.9), 0.02)
wg.inputs['Transmission Weight'].default_value = 0.92
led, _ = mat('led', (0, 0, 0), 0.4, emit=(1.0, 0.68, 0.0), estr=10.0)
ledw, _ = mat('ledw', (0, 0, 0), 0.4, emit=(0.9, 0.95, 1.0), estr=4.0)
lampbody, _ = mat('lampbody', (0.02, 0.02, 0.02), 0.4, 0.7)
pot, _ = mat('pot', (0.05, 0.05, 0.05), 0.7)
soil, _ = mat('soil', (0.02, 0.015, 0.01), 1.0)
leaf, lb = mat('leaf', (0.05, 0.12, 0.03), 0.5)
noise_color(leaf, lb, (0.025, 0.06, 0.015), (0.09, 0.17, 0.05), nscale=3)

# ---------- architecture ----------
# floor with tiles
box('floor', (0, -3, -0.05), (20, 10, 0.1), floor_m)
for i in range(-10, 11):
    box('jx', (i * 0.9 + 0.3, -3, 0.0005), (0.008, 10, 0.002), joint)
for j in range(0, 11):
    box('jy', (0, -j * 0.9 - 0.2, 0.0005), (20, 0.008, 0.002), joint)

# plaster wall left part
box('wall_l', (-3.4, 0.1, 2.0), (8.0, 0.2, 4.2), plaster)
# wood slat wall right part
box('back', (3.9, 0.12, 2.0), (6.6, 0.1, 4.2), backing)
x = 0.62
while x < 7.2:
    w = 0.045
    box('slat', (x + w / 2, 0.045, 2.0), (w, 0.05, 4.2), wood, bevel=0.004, segs=2)
    x += w + 0.022

# glass door / window on the left, warm interior glow
dx0, dx1, dz1 = -2.7, -1.0, 2.6
box('glow', ((dx0 + dx1) / 2, -0.012, dz1 / 2), (dx1 - dx0, 0.01, dz1), glass_in)
for xx in (dx0, (dx0 + dx1) / 2, dx1):
    box('frame_v', (xx, -0.03, dz1 / 2), (0.06, 0.08, dz1), alu)
for zz in (0.02, dz1):
    box('frame_h', ((dx0 + dx1) / 2, -0.03, zz), (dx1 - dx0 + 0.06, 0.08, 0.06), alu)
# a few interior silhouettes (shelf / lamp shapes) behind glass for depth
box('int_shelf', (-2.2, -0.02, 1.15), (0.6, 0.005, 0.03), alu)
box('int_tbl', (-1.5, -0.02, 0.75), (0.8, 0.005, 0.04), alu)

# ---------- battery (neutral, no branding) ----------
BX, BY = 1.02, -0.13
W, D = 0.64, 0.22
z = 0.0
box('plinth', (BX, BY + 0.01, 0.05), (W - 0.06, D - 0.04, 0.1), batt_dark, bevel=0.01)
z = 0.1
for i in range(3):
    h = 0.30
    box('module', (BX, BY, z + h / 2), (W, D, h - 0.008), batt, bevel=0.018, segs=4)
    # subtle side groove
    box('groove', (BX, BY - D / 2 - 0.0005, z + h - 0.03), (W - 0.08, 0.002, 0.004), batt_dark)
    z += h
h = 0.46
box('top', (BX, BY, z + h / 2), (W, D, h - 0.008), batt, bevel=0.02, segs=4)
box('topglass', (BX, BY - D / 2 - 0.002, z + h / 2 + 0.03), (W - 0.06, 0.004, h - 0.14), glassfront, bevel=0.006)
box('ledbar', (BX, BY - D / 2 - 0.006, z + 0.045), (W - 0.24, 0.004, 0.005), led, bevel=0.0015)
box('status', (BX + W / 2 - 0.08, BY - D / 2 - 0.006, z + h - 0.09), (0.03, 0.004, 0.006), ledw)
# small inverter / switch box on the wall next to it
box('switch', (BX + 0.62, -0.02, 1.45), (0.26, 0.09, 0.34), batt, bevel=0.012)
box('switch_led', (BX + 0.62, -0.068, 1.55), (0.012, 0.002, 0.012), led)
# conduit from battery to switch
bpy.ops.mesh.primitive_cylinder_add(radius=0.012, depth=0.75, location=(BX + 0.62, -0.03, 0.9))
bpy.context.active_object.data.materials.append(batt_dark)

# ---------- wall lights ----------
for lx in (-0.75, 3.3):
    bpy.ops.mesh.primitive_cylinder_add(radius=0.045, depth=0.26, location=(lx, -0.06, 2.35))
    bpy.context.active_object.data.materials.append(lampbody)
    for d in (1, -1):
        bpy.ops.object.light_add(type='SPOT', location=(lx, -0.12, 2.35 + d * 0.14))
        L = bpy.context.active_object
        L.data.energy = 140 if lx > 0 else 60
        L.data.color = (1.0, 0.72, 0.42)
        L.data.spot_size = math.radians(38)
        L.data.spot_blend = 0.6
        L.data.shadow_soft_size = 0.02
        L.rotation_euler = (0, 0, 0) if d == 1 else (math.pi, 0, 0)
        # tilt slightly toward wall so the cone grazes it
        L.rotation_euler.x += math.radians(-8 if d == 1 else 8)

# ---------- planters with simple grass ----------
def planter(px, w, h):
    box('pot', (px, -0.35, h / 2), (w, 0.42, h), pot, bevel=0.01)
    box('soil', (px, -0.35, h - 0.02), (w - 0.04, 0.38, 0.02), soil)
    bpy.ops.mesh.primitive_plane_add(size=1, location=(px, -0.35, h - 0.005))
    g = bpy.context.active_object
    g.scale = ((w - 0.06), 0.34, 1)
    bpy.ops.object.transform_apply(scale=True)
    ps = g.modifiers.new('grass', 'PARTICLE_SYSTEM').particle_system.settings
    ps.type = 'HAIR'
    ps.count = 600
    ps.hair_length = 0.5
    ps.use_advanced_hair = True
    ps.normal_factor = 0.3
    ps.factor_random = 0.6
    ps.brownian_factor = 0.0
    ps.length_random = 0.6
    ps.child_type = 'INTERPOLATED'
    ps.child_percent = 6
    ps.rendered_child_count = 6
    ps.clump_factor = 0.2
    ps.roughness_2 = 0.25
    ps.kink = 'WAVE'
    ps.kink_amplitude = 0.12
    ps.kink_frequency = 1.2
    ps.root_radius = 0.6
    ps.radius_scale = 0.006
    g.data.materials.append(leaf)
    g.particle_systems[0].settings.material = 1


planter(-0.45, 0.8, 0.45)
planter(3.6, 1.2, 0.45)

# ---------- world and camera ----------
w = bpy.data.worlds.new('dusk')
sc.world = w
w.use_nodes = True
bg = w.node_tree.nodes['Background']
bg.inputs['Color'].default_value = (0.02, 0.035, 0.07, 1)
bg.inputs['Strength'].default_value = 0.6
# cool fill from the sky
bpy.ops.object.light_add(type='AREA', location=(1.0, -4.5, 4.5))
F = bpy.context.active_object
F.data.energy = 220
F.data.size = 6
F.data.color = (0.55, 0.65, 1.0)
F.rotation_euler = (math.radians(50), 0, 0)
# warm key on the battery from the left (as if from the door)
bpy.ops.object.light_add(type='AREA', location=(-0.6, -1.6, 1.4))
K = bpy.context.active_object
K.data.energy = 55
K.data.size = 1.2
K.data.color = (1.0, 0.7, 0.45)
K.rotation_euler = (math.radians(80), 0, math.radians(-60))

bpy.ops.object.camera_add(location=(1.7, -2.0, 1.3))
cam = bpy.context.active_object
cam.data.lens = 36
cam.data.dof.use_dof = True
cam.data.dof.focus_distance = 2.05
cam.data.dof.aperture_fstop = 2.0
cam.rotation_euler = (math.radians(82), 0, math.radians(19))
sc.camera = cam

sc.render.filepath = OUT
sc.render.image_settings.file_format = 'PNG'
bpy.ops.render.render(write_still=True)
print('done', OUT)
