# Generates awenly-child/inc/listings-batch1.php from the researched list below.
# Each row: name, location, lat, lng, category, type, website, fact (from sources, own words)
import json, re

C = 'centre'
ROWS = [
# --- Leeds ---
("Leeds Wellbeing Centre", "Eastgate, Leeds, UK", 53.7999, -1.5372, "centre", C, "",
 "Leeds Wellbeing Centre is a charity based at Marquis House on Eastgate in Leeds city centre. It supports people living with mental health issues and funds that work by offering holistic treatments such as reflexology, so every booking also helps someone else."),
("Novavida Heart Centre", "Headingley, Leeds, UK", 53.8195, -1.5772, "massage", C, "",
 "Novavida Heart Centre works from the Headingley Enterprise & Arts Centre on Bennett Road and is part of the Novavida Hub, a holistic therapy clinic with bases in Leeds and Manchester. Its focus is holistic medicine, pain management, rehabilitation and soft tissue therapies."),
("Leeds Complementary Therapy Centre", "Otley Road, Leeds, UK", 53.8334, -1.5893, "centre", C, "",
 "Leeds Complementary Therapy Centre is a multi-room therapy centre on Otley Road in the Westwood area of north Leeds, where independent sports and holistic therapists see clients for massage and complementary treatments."),
("The Jade Centre Acupuncture & Chinese Herbal Medicine", "Chapel Allerton, Leeds, UK", 53.8296, -1.5371, "acupuncture", C, "",
 "The Jade Centre is an acupuncture and Chinese herbal medicine clinic on Blake Grove in Chapel Allerton, north Leeds."),
("The Good Health Centre Leeds", "Street Lane, Leeds, UK", 53.8392, -1.5205, "centre", C, "",
 "The Good Health Centre is a holistic health clinic on Street Lane in north Leeds, listed among the city's complementary health centres."),
("Headingley Wellbeing Centre", "Headingley, Leeds, UK", 53.8226, -1.5745, "centre", C, "",
 "Headingley Wellbeing Centre is a therapy space at The Annexe on Burton Crescent in Headingley, used by practitioners offering massage, talking therapies, hypnotherapy, Reiki and meditation."),
("Renew Therapies", "Park Place, Leeds, UK", 53.7994, -1.5536, "reiki", C, "",
 "Renew Therapies is a holistic practice on Park Place in Leeds city centre offering acupressure, reflexology, Indian head massage and holistic support for anxiety."),
("om holistic", "Moortown, Leeds, UK", 53.8504, -1.5379, "reiki", C, "",
 "óm holistic is a tranquil therapy studio in Moortown, north Leeds, focused on nurturing holistic health through therapies such as reflexology. It is a women-only space."),
("We Are Wellness", "Headingley, Leeds, UK", 53.8228, -1.5765, "centre", C, "",
 "We Are Wellness is a wellbeing centre on North Hill Road in Headingley that hosts independent practitioners, including Bowen therapy and breathwork sessions."),
# --- Birmingham ---
("Birmingham Holistic Health Centre", "Kings Norton, Birmingham, UK", 52.4167, -1.9330, "centre", C, "",
 "Birmingham Holistic Health Centre is a multi-award-winning natural health centre at The Lakeside Centre on Lifford Lane, Kings Norton. Alongside massage, reflexology and Angelic Reiki it runs courses and regular events with holistic therapists from across the UK."),
("House of Health", "Jewellery Quarter, Birmingham, UK", 52.4833, -1.9133, "centre", C, "",
 "House of Health on Pope Street, Birmingham, combines conventional medicine with complementary therapies, focusing on root causes rather than only managing symptoms."),
("Wellness Synergy UK", "Hurst Street, Birmingham, UK", 52.4741, -1.8960, "massage", C, "",
 "Wellness Synergy UK is a city-centre therapy space at Albany House on Hurst Street, offering an extensive range of massage and holistic therapies."),
("Renaissance Therapy Centre", "Harborne, Birmingham, UK", 52.4600, -1.9530, "reiki", C, "",
 "Renaissance Therapy Centre in Harborne is a multi-room therapy centre whose practitioners include reflexology and energy clearing specialists."),
# --- Glasgow ---
("Woodland Herbs", "Glasgow, Scotland", 55.8686, -4.2770, "acupuncture", C, "",
 "Woodland Herbs is a Glasgow complementary medicine centre with a herbal health shop. Therapies on offer have included the Alexander technique, acupuncture, Bowen therapy, counselling, hypnotherapy, osteopathy, reflexology, Reiki and shiatsu."),
("Yoga Meditation Healing", "Lansdowne Crescent, Glasgow, Scotland", 55.8728, -4.2786, "yoga", C, "",
 "Yoga Meditation Healing on Lansdowne Crescent in Glasgow's West End runs courses in wellbeing, stress management, relaxation, yoga and meditation."),
("Namaste Holistic Therapies", "West End, Glasgow, Scotland", 55.8730, -4.2900, "massage", C, "",
 "Namaste Holistic Therapies is a peaceful massage centre in Glasgow's West End, set up as an escape from the physical, mental and emotional pressures of everyday life."),
("Love Yourself Beauty & Holistic Wellness Centre", "Glasgow, Scotland", 55.8642, -4.2518, "reiki", C, "",
 "Love Yourself Beauty & Holistic Wellness Centre in Glasgow describes itself as a space where self-care meets soulful healing, with Reiki among its holistic therapies."),
("Glasgow Salt Therapy", "High Street, Glasgow, Scotland", 55.8590, -4.2390, "spa", C, "",
 "Glasgow Salt Therapy offers salt therapy sessions near the High Street in Glasgow's Merchant City area."),
("Westbourne Medical Studios", "Park, Glasgow, Scotland", 55.8679, -4.2756, "centre", C, "",
 "Westbourne Medical Studios on Lynedoch Crescent in Glasgow's Park district is a clinic space listed for holistic therapy and other health services."),
("Tir na Nog Holistic Centre", "Balfron Station, Stirlingshire, Scotland", 56.0736, -4.3420, "centre", C, "",
 "Tir na Nog Holistic Centre is a rural holistic centre at Balfunning near Balfron Station and Drymen, north of Glasgow, used by therapists for in-person sessions."),
# --- Belfast / Northern Ireland ---
("Holistic Therapies Belfast", "Howard Street, Belfast, Northern Ireland", 54.5955, -5.9330, "massage", C, "",
 "Holistic Therapies Belfast is a massage practice on Howard Street in Belfast city centre, offering personalised treatment for stress, anxiety, pain and tension."),
("Natural Roots Wellness", "Stranmillis, Belfast, Northern Ireland", 54.5736, -5.9370, "massage", C, "",
 "Natural Roots Wellness on Stranmillis Road is a massage therapy centre in south Belfast offering holistic massage, holistic facials and longer wellness sessions."),
("Centre for Health and Well Being", "Upper Springfield Road, Belfast, Northern Ireland", 54.5870, -6.0060, "centre", C, "",
 "The Centre for Health and Well Being on Upper Springfield Road in west Belfast offers holistic, complementary therapies to anyone suffering undue stress, and has a spare equipped therapy room for self-employed therapists."),
("The Room Massage & Holistic Therapies Centre", "University Street, Belfast, Northern Ireland", 54.5836, -5.9310, "massage", C, "",
 "The Room is a massage and holistic therapies centre on University Street near Queen's Quarter, offering acupressure, deep tissue, foot and lymphatic drainage massage."),
("Source Wellbeing Centre", "Beersbridge Road, Belfast, Northern Ireland", 54.5945, -5.8960, "centre", C, "",
 "Source Wellbeing Centre is a wellbeing and therapy centre on Beersbridge Road in east Belfast."),
("Harmony Holistic Healing", "Bloomfield Avenue, Belfast, Northern Ireland", 54.5935, -5.8930, "reiki", C, "",
 "Harmony Holistic Healing on Bloomfield Avenue in east Belfast offers reflexology, Indian head massage, Reiki, full body and hot stone massage."),
("Natural Therapy Belfast", "Wynchurch Road, Belfast, Northern Ireland", 54.5640, -5.9010, "centre", C, "",
 "Natural Therapy on Wynchurch Road in south-east Belfast is listed for holistic therapy and nutrition."),
("Shambala Holistic & Retreat Centre", "Derrylin, Co. Fermanagh, Northern Ireland", 54.1960, -7.5730, "sound", 'retreat', "https://www.shambalaholisticandretreatcentre.com/",
 "Shambala Holistic & Retreat Centre near Derrylin, Enniskillen, offers holistic therapies, sound baths, yoga classes and wellness days and weekend retreats."),
("Aurora Healing Centre", "Keady, Co. Armagh, Northern Ireland", 54.2470, -6.7030, "centre", C, "",
 "Aurora Healing Centre on Derrynoose Road near Keady, County Armagh, offers healing sessions alongside therapies such as acupuncture, massage, reflexology, hypnotherapy and body stress release."),
# --- New York ---
("MNDFL", "Greenwich Village, New York, USA", 40.7325, -73.9950, "yoga", C, "",
 "MNDFL is a dedicated meditation studio in New York, with its flagship on East 8th Street in Greenwich Village and further locations in Manhattan and Brooklyn. It has also been known for regular sound bath sessions."),
("Reforesters Laboratory", "Williamsburg, Brooklyn, New York, USA", 40.7140, -73.9610, "sound", C, "",
 "Reforesters Laboratory is an experimental adaptogenic cafe and sound clinic in Williamsburg, Brooklyn, hosting sound baths led by sound healing practitioners."),
("Noir Yoga", "Bed-Stuy, Brooklyn, New York, USA", 40.6888, -73.9220, "yoga", C, "",
 "Noir Yoga on Ralph Avenue in Bed-Stuy, Brooklyn, is a yoga studio that also hosts candlelit sound healing sessions open to all levels."),
("Brooklyn Acupuncture Project", "Brooklyn, New York, USA", 40.6782, -73.9442, "acupuncture", C, "",
 "Brooklyn Acupuncture Project is an acupuncture practice in Brooklyn that has hosted sound baths tied to the full and new moon cycle."),
("Brooklyn Yoga Club", "Clinton Hill, Brooklyn, New York, USA", 40.6890, -73.9660, "yoga", C, "",
 "Brooklyn Yoga Club is a yoga studio in Clinton Hill, Brooklyn, which has brought regular sound bath sessions into its programme."),
("Sky Ting Yoga", "Manhattan, New York, USA", 40.7180, -73.9990, "yoga", C, "",
 "Sky Ting is a popular downtown New York yoga studio that has also run monthly sound bath sessions."),
# --- Austin ---
("Sol Healing & Wellness Center", "North Austin, Texas, USA", 30.4310, -97.6830, "centre", C, "",
 "Sol Healing & Wellness Center on Ann Place in north Austin is a holistic healing studio offering acupuncture, counselling, sound therapy, wellness coaching, massage and yoga workshops. It was the first business in Austin with a vibrating floor in its yoga studio."),
("Rosedale Acupuncture & Wellness", "Austin, Texas, USA", 30.3270, -97.7430, "acupuncture", C, "",
 "Rosedale Acupuncture & Wellness is a holistic wellness centre that has served the Austin area for over a decade, providing acupuncture and holistic remedies."),
("The Cancer Wellness Center", "North Austin, Texas, USA", 30.3720, -97.7270, "acupuncture", C, "",
 "The Cancer Wellness Center on Steck Avenue in Austin offers complementary support for people going through cancer treatment, including acupuncture, oncology massage, lymphatic drainage, meditation instruction and Reiki, alongside their medical care."),
("Akasha Acupuncture & Massage", "Pond Springs, Austin, Texas, USA", 30.4470, -97.7740, "acupuncture", C, "",
 "Akasha Acupuncture & Massage on Pond Springs Road in north-west Austin is a holistic clinic offering massage, cupping, acupuncture and herbal medicine, with a focus on integrative pain management."),
("All Is Well Austin", "Austin, Texas, USA", 30.2672, -97.7431, "acupuncture", C, "",
 "All Is Well Austin is a holistic wellness centre offering acupuncture, NAET allergy work and facial acupuncture."),
("Natural Health Center of Austin", "South Austin, Texas, USA", 30.2380, -97.7660, "acupuncture", C, "",
 "The Natural Health Center of Austin is an herbal medicine and acupuncture clinic, also offering nutrition services, which moved to South First Street in south Austin."),
("Serasana Austin", "Westlake, Austin, Texas, USA", 30.3360, -97.8040, "yoga", C, "",
 "Serasana Austin in Davenport Village, Westlake, has offered acupuncture, massage, yoga and a tea bar to the community since 2016."),
("North Austin Acupuncture & Wellness Center", "North Austin, Texas, USA", 30.4440, -97.7660, "acupuncture", C, "",
 "North Austin Acupuncture & Wellness Center on Athens Trail focuses on prevention and on treating pain, whether physical or emotional, with acupuncture and herbs."),
# --- Los Angeles ---
("Heal Los Angeles", "Manhattan Beach, California, USA", 33.8847, -118.4109, "centre", C, "",
 "Heal Los Angeles, formerly Heal EastWest, is a holistic healing centre in Manhattan Beach. Therapies include cupping, Reiki, sound healing, craniosacral therapy, lymphatic drainage and cosmetic acupuncture."),
("Gentle Wellness Center", "Santa Monica, California, USA", 34.0195, -118.4912, "spa", C, "",
 "Gentle Wellness Center in Santa Monica is an eco-minded wellness space offering private infrared saunas, energy healing, craniosacral therapy and acupuncture."),
("The Akasha Center for Integrative Medicine", "Santa Monica, California, USA", 34.0250, -118.4800, "centre", C, "",
 "The Akasha Center for Integrative Medicine is a long-standing Los Angeles integrative medicine centre known for Ayurvedic Panchakarma detox programmes."),
("Leimert Wellness", "Leimert Park, Los Angeles, California, USA", 34.0080, -118.3320, "acupuncture", C, "",
 "Leimert Wellness is a holistic healthcare centre in Los Angeles offering acupuncture, psychotherapy, neurofeedback, Ayurveda, functional medicine, herbalism and nutrition."),
("The Soundbath Center", "Eagle Rock, Los Angeles, California, USA", 34.1390, -118.2120, "sound", C, "",
 "The Soundbath Center in Eagle Rock has hosted sound baths since 2015 in small groups of about ten, using gongs and crystal singing bowls. It is also home to a soundbath practitioner training started in 2017."),
("Golden Folk Wellness", "Silver Lake, Los Angeles, California, USA", 34.0870, -118.2700, "sound", C, "",
 "Golden Folk Wellness in Silver Lake has hosted monthly sound baths that combine Reiki and acupuncture."),
("The Five Sense Collective", "Malibu, California, USA", 34.0259, -118.7798, "sound", C, "",
 "The Five Sense Collective in Malibu is a holistic group whose sound baths aim to bridge science and spirituality."),
("Joyful Alchemy", "West Los Angeles, California, USA", 33.9970, -118.4300, "sound", C, "",
 "Joyful Alchemy is a West Los Angeles healing space hosting group sound baths, Reiki and craniosacral sessions."),
("Blessed Intention", "Los Angeles, California, USA", 34.0050, -118.3500, "reiki", C, "",
 "Blessed Intention in Los Angeles offers Reiki, infrared sauna, sound baths, light therapy and ear seeding, plus crystals, oils and candles."),
# --- Sedona ---
("Sacred Arts Sanctuary", "Sedona, Arizona, USA", 34.8697, -111.7610, "centre", C, "",
 "Sacred Arts Sanctuary is a spiritual centre for healing arts in Sedona run as a collective of independent practitioners. Services include hypnotherapy, massage, sound healing, life coaching, energy work, meditation classes and shamanic journeying."),
("Spiritflow Sedona Healing & Retreat Center", "Sedona, Arizona, USA", 34.8650, -111.7900, "reiki", 'retreat', "",
 "Spiritflow Sedona Healing & Retreat Center specialises in immersive one-day, weekend and multi-day retreats for personal reset and spiritual growth."),
("Mii amo Spa", "Boynton Canyon, Sedona, Arizona, USA", 34.9080, -111.8250, "spa", C, "",
 "Mii amo is a destination spa on Boynton Canyon Road in Sedona, known as a holistic wellness haven among the red rocks."),
("Sacred Vortex Holistic Therapies", "Village of Oak Creek, Arizona, USA", 34.7800, -111.7630, "reiki", C, "",
 "Sacred Vortex Holistic Therapies opened in 2022 on Castle Rock Drive in the Village of Oak Creek, offering a wide range of healing modalities including Access Bars and chakra balancing."),
("Gateway Cottage Wellness Center", "Uptown Sedona, Arizona, USA", 34.8710, -111.7600, "reiki", C, "",
 "Gateway Cottage Wellness Center near uptown Sedona offers a diverse menu of holistic and spiritual healing traditions."),
("Sedona Mago Center for Well-Being & Retreat", "Sedona, Arizona, USA", 34.8170, -111.6500, "yoga", 'retreat', "",
 "Sedona Mago Center for Well-Being & Retreat on Bill Gray Road is a retreat in the red rocks offering meditation, energy healing and personal growth programmes."),
("SpiritQuest Sedona Retreats", "Sedona, Arizona, USA", 34.8600, -111.7800, "reiki", 'retreat', "",
 "SpiritQuest Sedona Retreats offers personalised solo retreats and day packages focused on mind, body and spirit, on a non-denominational basis."),
("Intuitive Wellness Center", "West Sedona, Arizona, USA", 34.8630, -111.8000, "centre", C, "",
 "Intuitive Wellness Center on West State Route 89A is a health and wellness business in West Sedona."),
# --- Portland ---
("Mandala Medicine & Wellness", "Portland, Oregon, USA", 45.5230, -122.6600, "centre", C, "",
 "Mandala Medicine & Wellness is a Portland holistic healthcare centre offering acupuncture, massage therapy, physical therapy and naturopathic medicine, blending Western and Eastern approaches."),
("Wellness At The Center", "Lents, Portland, Oregon, USA", 45.4830, -122.5720, "acupuncture", C, "",
 "Wellness At The Center on SE Foster Road in Portland's Lents neighbourhood offers acupuncture, Chinese medical massage, dietary therapy and herbal medicine."),
("Portland Healing Space", "Portland, Oregon, USA", 45.5350, -122.6500, "acupuncture", C, "",
 "Portland Healing Space is an integrated holistic healthcare centre offering acupuncture, chiropractic care, naturopathy, therapeutic massage, nutrition planning and energy work."),
("Woodstock Wellness Center", "Woodstock, Portland, Oregon, USA", 45.4790, -122.6150, "acupuncture", C, "",
 "Woodstock Wellness Center on SE Woodstock Boulevard offers Chinese medicine, acupuncture, massage, yoga and life coaching, plus fertility support."),
("North Portland Wellness Center", "Portland, Oregon, USA", 45.5420, -122.6620, "massage", C, "",
 "North Portland Wellness Center on NE Martin Luther King Jr Boulevard was established in 2007 and offers acupuncture, massage therapy and chiropractic care."),
("Root Whole Body", "Northwest District, Portland, Oregon, USA", 45.5280, -122.6940, "spa", C, "",
 "Root Whole Body is a holistic spa and wellness centre in Portland's Northwest District offering services from massage to acupuncture."),
("Potentials Wellness Center", "Portland, Oregon, USA", 45.5150, -122.6400, "massage", C, "",
 "Potentials Wellness Center in Portland offers acupuncture, massage therapy and private yoga sessions with a focus on individual care."),
("Winding Willow Acupuncture & Wellness", "Southeast Portland, Oregon, USA", 45.5030, -122.6500, "acupuncture", C, "",
 "Winding Willow Acupuncture & Wellness on SE Clinton Street houses independent practitioners offering acupuncture, massage, cupping, herbal consultations and bodywork."),
("Jade River Healing Arts Center", "Portland, Oregon, USA", 45.5100, -122.6300, "acupuncture", C, "",
 "Jade River Healing Arts Center in Portland offers chiropractic, acupuncture and massage in a calm setting."),
("East Bridge Wellness", "Portland, Oregon, USA", 45.5200, -122.6550, "acupuncture", C, "",
 "East Bridge Wellness is a Portland healing centre built around acupuncture, massage and related modalities."),
# --- Cardiff ---
("MindBody Oasis", "Cardiff, Wales", 51.4980, -3.2000, "spa", C, "",
 "MindBody Oasis is a holistic therapy centre in Cardiff specialising in non-invasive natural facials and reflexology, including the award-winning Zone Face Lift."),
("Samye Foundation Wales Mindfulness Centre", "Canton, Cardiff, Wales", 51.4810, -3.2050, "yoga", C, "",
 "The Mindfulness & Wellbeing Centre run by the Samye Foundation on Cowbridge Road East in Canton hosts meditation alongside complementary therapists."),
("Wellfield Osteopathic Clinic", "Roath, Cardiff, Wales", 51.4920, -3.1640, "massage", C, "",
 "Wellfield Osteopathic Clinic at The Globe Centre on Wellfield Road, Roath, was established in 2002 and offers osteopathy, cranial osteopathy and craniosacral therapy."),
("The Body Mind Clinic", "Newport Road, Cardiff, Wales", 51.4870, -3.1650, "massage", C, "",
 "The Body Mind Clinic on Newport Road, Cardiff, is a wellness clinic whose therapists offer classic and therapeutic massage, facials and body treatments."),
("Optimal Wellness Centre", "Gabalfa, Cardiff, Wales", 51.5010, -3.2010, "counselling", C, "",
 "Optimal Wellness Centre on Whitchurch Road in Gabalfa is a therapy centre used by practitioners including a hypnotherapy clinic."),
("White Cat Studio", "Llanishen, Cardiff, Wales", 51.5300, -3.1900, "reiki", C, "",
 "White Cat Studio on Heol Llanishen Fach in north Cardiff hosts therapists offering Reiki healing and aromatherapy massage."),
("The Whitchurch Clinic", "Whitchurch, Cardiff, Wales", 51.5150, -3.2180, "massage", C, "",
 "The Whitchurch Clinic on Merthyr Road is a therapy clinic in Whitchurch, Cardiff, offering reflexology, Reiki and massage."),
# --- Bath ---
("The Laura Place Clinic", "Bath, Somerset, UK", 51.3830, -2.3550, "centre", C, "",
 "The Laura Place Clinic in central Bath occupies a site with decades of history in complementary therapy."),
("The Park Clinic Bath", "Lower Weston, Bath, UK", 51.3880, -2.3830, "acupuncture", C, "",
 "The Park Clinic on Park Road in Lower Weston offers acupuncture and other therapies, including the Bowen Method and low-intensity laser therapy."),
("Bath Natural Remedies", "Northumberland Place, Bath, UK", 51.3820, -2.3600, "centre", C, "",
 "Bath Natural Remedies on Northumberland Place is the Neal's Yard Remedies heritage partner in Bath. Co-owned by a naturopath, an acupuncturist and a medical herbalist, it runs natural therapy rooms with a wide choice of therapies."),
("Combe Grove Health and Wellbeing Centre", "Monkton Combe, Bath, UK", 51.3640, -2.3240, "spa", C, "",
 "Combe Grove is a health and wellbeing centre on Brassknocker Hill, just outside Bath."),
("Metta Yoga & Massage", "Bath, Somerset, UK", 51.3810, -2.3590, "yoga", C, "",
 "Metta Yoga & Massage is close to the centre of Bath, with free client parking, offering a range of massages and yoga therapies."),
("Active Health Bath", "Charles Street, Bath, UK", 51.3820, -2.3660, "acupuncture", C, "",
 "Active Health on Charles Street is a multi-therapy clinic in Bath focused on solving aches and pains and improving physical performance."),
# --- Liverpool ---
("Centred Well Being Services", "Liverpool 8, Liverpool, UK", 53.3920, -2.9650, "counselling", C, "",
 "Centred Well Being Services is a holistic and talking therapies centre in Liverpool 8, offering complementary therapies, counselling and specialist fertility support."),
("Holistic Approaches", "Ullet Road, Liverpool, UK", 53.3860, -2.9390, "reiki", C, "",
 "Holistic Approaches is a therapy centre on Ullet Road in south Liverpool, founded in 2012, offering a variety of holistic treatments with a personal approach."),
("Alternatively Better", "Grassendale, Liverpool, UK", 53.3600, -2.9180, "centre", C, "",
 "Alternatively Better on Aigburth Road in Grassendale is a health and wellbeing centre providing complementary, holistic and beauty therapies."),
("Pure Therapy Clinic", "Rodney Street, Liverpool, UK", 53.4020, -2.9720, "centre", C, "",
 "Pure Therapy Clinic is a holistic therapy centre on Rodney Street in Liverpool's Georgian Quarter."),
("The Healing Collective Liverpool", "Liverpool city centre, UK", 53.4040, -2.9800, "reiki", C, "",
 "The Healing Collective is a relaxing therapy space in the centre of Liverpool, a few minutes' walk from Liverpool Central station."),
("Liverpool Hypnotherapy and Holistic Therapies", "Walton, Liverpool, UK", 53.4500, -2.9580, "counselling", C, "",
 "Liverpool Hypnotherapy and Holistic Therapies on Crescent Road, Walton, offers hypnotherapy, stop-smoking support, Reiki, Indian head massage and holistic massage."),
("Liverpool Ayurveda and Herbs Clinic", "Wavertree, Liverpool, UK", 53.3970, -2.9300, "centre", C, "",
 "Liverpool Ayurveda and Herbs Clinic on Lawrence Road, Wavertree, is an Ayurvedic and herbal medicine clinic."),
("The Lodge Wellness Centre", "West Derby, Liverpool, UK", 53.4300, -2.9100, "centre", C, "",
 "The Lodge Wellness Centre on Yew Tree Lane in the West Derby area of Liverpool is a wellness centre for therapies and classes."),
("Wellness at 57", "Georgian Quarter, Liverpool, UK", 53.4000, -2.9700, "centre", C, "",
 "Wellness at 57 is a holistic space in Liverpool's Georgian Quarter hosting practitioners such as Ayurvedic consultants."),
# --- Extra ---
("Predictions Holistic Centre", "Wallasey, Wirral, UK", 53.4230, -3.0480, "reiki", C, "",
 "Predictions Holistic Centre on Liscard Road in Wallasey, across the Mersey from Liverpool, is a holistic centre on the Wirral."),
("Cowan House Health, Consulting & Lifestyle Centre", "Weston-super-Mare, Somerset, UK", 51.3500, -2.9800, "centre", C, "",
 "Cowan House on Ellenborough Park North in Weston-super-Mare offers a wide choice of alternative health services, including hypnotherapy and Indian head massage, from experienced therapists."),
("York House Centre for Integrated and Complementary Medicine", "Taunton, Somerset, UK", 51.0150, -3.1000, "centre", C, "",
 "York House in Taunton brings medical and nursing expertise together with complementary therapies, delivered by a team of practitioners."),
("Centre for Complementary Therapies Inverness", "Inverness, Scotland", 57.4800, -4.2550, "acupuncture", C, "",
 "The Centre for Complementary Therapies at Maslin House on Kinmylies Way, Inverness, offers therapies including acupuncture, osteopathy, cranial osteopathy, holistic massage and nutritional therapy."),
("Elysia Therapeutic Centre", "Stourbridge, West Midlands, UK", 52.4560, -2.1600, "centre", C, "",
 "Elysia Therapeutic Centre on Bowling Green Road in Stourbridge offers complementary therapies such as reflexology and diet and nutrition advice, with a free initial chat to find the right therapy."),
("Equilibrium Complementary Health Centre", "Lewes, East Sussex, UK", 50.8720, 0.0080, "centre", C, "",
 "Equilibrium Complementary Health Centre on Kingston Road in Lewes is a complementary health centre offering holistic therapies and counselling."),
("Sage Acupuncture", "North Austin, Texas, USA", 30.3722, -97.7268, "acupuncture", C, "",
 "Sage Acupuncture on Steck Avenue in Austin focuses on fertility treatment and women's health."),
("Synergy Healthcare Belfast", "Belfast, Northern Ireland", 54.5970, -5.9300, "centre", C, "",
 "Synergy Healthcare is a Belfast clinic offering a wide range of complementary therapies and treatments."),
("Woodlands Wellbeing Glasgow", "Woodlands, Glasgow, Scotland", 55.8700, -4.2780, "centre", C, "",
 None),
]
import sys
BATCH = int(sys.argv[1]) if len(sys.argv)>1 else 1
if BATCH==2:
    sys.path.insert(0,'/home/claude/awenly/tools')
    from rows2_a import ROWS_A; from rows2_b import ROWS_B; from rows2_c import ROWS_C
    ROWS = ROWS_A+ROWS_B+ROWS_C
EMAILS = {}
if BATCH>=3:
    import importlib
    sys.path.insert(0,'/home/claude/awenly/tools')
    _R = getattr(importlib.import_module('rows%d' % BATCH), 'ROWS%d' % BATCH)
    ROWS = [r[:8] for r in _R]
    EMAILS = {r[0]:(r[8],r[9]) for r in _R}
ROWS = [r for r in ROWS if r[7]]

TERMS = {'centre':[1794,1786],'massage':[1801,1794],'acupuncture':[1800,1794],'sound':[1790,1789],
         'yoga':[1792,1789],'spa':[1794,1801],'reiki':[1788,1794],'counselling':[1786,1794]}
PHOTO = {'sound':11832,'yoga':11833,'massage':11834,'acupuncture':11835,'counselling':11836,'spa':11838,'reiki':11841,'centre':11842}
LABEL = {'centre':'Holistic Wellbeing Centre','massage':'Massage & Bodywork','acupuncture':'Acupuncture & Natural Medicine',
         'sound':'Sound Bath & Sound Healing','yoga':'Yoga & Meditation','spa':'Spa & Relaxation','reiki':'Reiki & Energy Healing','counselling':'Counselling & Holistic Therapy'}
KW = {'centre':'holistic wellbeing centre','massage':'massage therapy','acupuncture':'acupuncture clinic','sound':'sound bath',
      'yoga':'yoga and meditation','spa':'wellness spa','reiki':'Reiki and energy healing','counselling':'holistic therapy'}

CITY = {
 'Leeds': "Leeds has one of the busiest wellbeing scenes in Yorkshire, from Headingley and Chapel Allerton to the city centre, so it is easy to combine a session with a walk, a café stop or a day in town.",
 'Birmingham': "Birmingham's wellbeing community stretches from the city centre to leafy suburbs such as Harborne and Kings Norton, with good bus and rail links making most centres easy to reach.",
 'Glasgow': "Glasgow has a lively holistic community, especially around the West End and the city centre, and most venues are close to the subway or a short bus ride away.",
 'Belfast': "Belfast's complementary therapy scene is spread across the city centre, the university area and east and west Belfast, with most venues reachable by Metro bus.",
 'Northern Ireland': "Outside Belfast, Northern Ireland's countryside is home to a number of quieter holistic centres and retreats, ideal if you want time away as well as a treatment.",
 'Brooklyn': "New York has one of the largest wellbeing communities in the world, and Brooklyn in particular is known for independent studios mixing yoga, meditation and sound.",
 'New York': "New York has one of the largest wellbeing communities in the world, with meditation studios, yoga spaces and holistic clinics across Manhattan and Brooklyn.",
 'Brighton': "Brighton and Hove have one of the liveliest wellbeing scenes on the south coast, with meditation centres, yoga studios and holistic practitioners close to the seafront and the North Laine.",
 'London': "London has a huge holistic health community, from meditation centres and sound healing studios to yoga spaces and natural health clinics in every borough.",
 'Manchester': "Manchester has a growing community of meditation centres, yoga studios and holistic practitioners, from the city centre to Chorlton and the southern suburbs.",
 'Canterbury': "Canterbury and the surrounding area of Kent have a friendly community of meditation groups, yoga teachers and holistic practitioners.",
 'Reading': "Reading has a good choice of meditation classes, yoga studios and complementary therapists within easy reach of the town centre.",
 'Preston': "Preston and the wider Lancashire area offer a range of meditation classes, yoga studios and holistic practitioners.",
 'Limerick': "Limerick has a warm and growing wellbeing community, with yoga studios, meditation groups and holistic therapists in the city and across the county.",
 'Pocklington': "The countryside around Pocklington and York is home to retreat centres and wellbeing venues ideal for slowing down.",
 'Houston': "Houston is a large and diverse city with a growing community of meditation centres, yoga studios and holistic practitioners, from the Heights and Montrose to the suburbs.",
 'Toronto': "Toronto has one of Canada's biggest holistic health communities, with wellness centres, yoga studios and natural health clinics in neighbourhoods across the city.",
 'Austin': "Austin has a strong culture of holistic health, with acupuncture clinics, yoga studios and integrative centres spread from downtown to the northern and western suburbs.",
 'California': "Los Angeles is a hub for holistic wellness, from Santa Monica and Manhattan Beach on the coast to Silver Lake and Eagle Rock on the east side.",
 'Arizona': "Sedona, set among the red rocks of northern Arizona, is famous for its vortex sites and draws visitors from around the world for retreats, energy work and spiritual healing.",
 'Oregon': "Portland has a long tradition of natural medicine, with many acupuncture clinics, naturopaths and integrative centres across its neighbourhoods.",
 'Cardiff': "Cardiff's wellbeing community is spread across Canton, Roath, Whitchurch and the city centre, with plenty of independent therapists and small clinics.",
 'Bath': "Bath, with its history as a spa city, has a long tradition of complementary health, and most clinics are within walking distance of the city centre.",
 'Nottingham': "Nottingham's wellbeing community spans the city centre, West Bridgford and Mapperley, and most venues are a short tram or bus ride away.",
 'Sheffield': "Sheffield, the greenest city in England, has a strong independent wellbeing scene, especially around Nether Edge, Sharrow and the south-west of the city.",
 'Newcastle': "Newcastle's holistic scene stretches from the city centre to Jesmond and out into the Northumberland countryside, with most venues close to the Metro.",
 'York': "York's historic centre and surrounding villages are home to many independent therapists and small clinics, ideal for combining a treatment with a day in the city.",
 'Colorado': "Boulder, at the foot of the Rocky Mountains, is known across the US for its outdoor lifestyle and long tradition of integrative and holistic health.",
 'North Carolina': "Asheville, in the Blue Ridge Mountains of Western North Carolina, has a long reputation as a destination for wellness retreats and natural healing.",
 'Oxford': "Oxford and the surrounding Oxfordshire towns have a long-established complementary health community, from Summertown and Headington to East Oxford.",
 'Norwich': "Norwich and the wider Norfolk area have a friendly holistic community, with clinics in the city centre and quieter therapy spaces out towards the Broads.",
 'Derry': "Derry, with its historic walled city centre, has a growing community of holistic therapists and wellbeing spaces on both sides of the Foyle.",
 'Washington': "Seattle has one of the strongest natural medicine communities in the US, with acupuncture clinics, yoga studios and holistic centres across its neighbourhoods.",
 'New Mexico': "Santa Fe has drawn healers and seekers for generations, and today it is home to many holistic centres, spas and retreat spaces among the high desert landscape.",
 'Exeter': "Exeter and the wider Devon area offer a relaxed holistic scene, from the city centre to the coast and countryside.",
 'Cambridge': "Cambridge has an active wellbeing community, with independent clinics around Mill Road and the city centre and more in the surrounding villages.",
 'San Diego': "San Diego's laid-back coastal lifestyle supports a large holistic community, from Ocean Beach and Point Loma to Mission Hills and North Park.",
 'Denver': "Denver, the Mile High City, has a large and growing community of acupuncture clinics, holistic centres and yoga studios across its neighbourhoods.",
 'Bristol': "Bristol has one of the UK's liveliest complementary health communities, from Clifton and Redland to Gloucester Road and the wider city.",
 'Liverpool': "Liverpool's holistic scene ranges from the Georgian Quarter and Rodney Street to south Liverpool suburbs such as Aigburth and Grassendale.",
}
def city_para(loc):
    for k in ['Brighton','London','Manchester','Canterbury','Reading','Preston','Limerick','Pocklington','Houston','Toronto','Denver','Bristol','San Diego','Brooklyn','Derry','Northern Ireland','Belfast','New York','California','Arizona','Oregon','Austin','Colorado','North Carolina','Washington','New Mexico','Leeds','Birmingham','Glasgow','Cardiff','Bath','Liverpool','Nottingham','Sheffield','Newcastle','York','Cambridge','Oxford','Norwich','Exeter']:
        if (k in loc) if k!='Derry' else any(x.strip()=='Derry' for x in loc.split(',')):
            if k=='Northern Ireland' and 'Belfast' in loc: return CITY['Belfast']
            if k=='Northern Ireland' and any(x.strip()=='Derry' for x in loc.split(',')): return CITY['Derry']
            if k=='Bath' and 'Bath, Somerset' not in loc and 'Bath, UK' not in loc and 'Weston, Bath' not in loc: continue
            return CITY[k]
    if 'Stirlingshire' in loc: return CITY['Glasgow']
    town = loc.split(',')[0]
    return f"It is a handy option for anyone in {town} and the surrounding area looking for holistic support close to home, without travelling into a bigger city."

CAT = {
 'centre': ["Holistic centres like this bring several practitioners together under one roof, so you can try different approaches, such as massage, reflexology, Reiki or talking therapies, and find what suits you.",
            "A multi-therapy centre is a good place to start if you are new to complementary health: you can talk through what you need and be pointed to the therapy and practitioner that fit best."],
 'massage': ["Massage and bodywork can ease muscle tension, support recovery and help the nervous system settle. Many people book regular sessions as part of looking after their stress levels.",
             "Hands-on treatments such as therapeutic, deep tissue or holistic massage work on both body and mind, releasing tension and giving you time to switch off."],
 'acupuncture': ["Acupuncture and natural medicine take a whole-person view of health. A first appointment usually includes a detailed conversation about your health, sleep, diet and lifestyle before any treatment.",
                 "Clinics like this often combine acupuncture with approaches such as herbal medicine, cupping or nutrition advice, building a plan around your needs."],
 'sound': ["Sound baths use instruments such as gongs, crystal singing bowls and chimes to guide you into deep relaxation. You simply lie down, get comfortable and let the sound wash over you.",
           "Sound healing sessions are an easy way into meditation: the sound gives the mind something to rest on, and many people say they leave calmer and more rested."],
 'yoga': ["Yoga and meditation classes help build strength, flexibility and a calmer mind. Most studios welcome complete beginners and offer gentler classes alongside more dynamic ones.",
          "Regular meditation and mindful movement are among the simplest ways to manage stress, and a studio gives you a teacher and a community to practise with."],
 'spa': ["Spa and relaxation treatments are a chance to slow down and recharge, whether through heat, water, massage or skin treatments.",
         "Relaxation-focused venues are ideal for a treat, a gift or a reset day, and many combine holistic treatments with more traditional spa rituals."],
 'reiki': ["Reiki and energy healing are gentle, non-invasive practices. You usually stay fully clothed and lie or sit comfortably while the practitioner works with light touch or hands just above the body.",
           "Energy work such as Reiki, chakra balancing or crystal healing is often chosen for relaxation and emotional balance, and pairs well with massage or reflexology."],
 'counselling': ["Talking therapies and holistic approaches such as hypnotherapy can help with stress, anxiety, habits and life changes, in a confidential and supportive setting.",
                 "Combining talking therapy with holistic treatments can support both mind and body, and a first session is usually a chance to talk about what you want to work on."],
}
FIRST = {
 'centre': "On a first visit you can expect a short chat about how you are feeling and what you hope to get from your sessions, so the team can suggest a suitable therapy.",
 'massage': "Before a first treatment you will usually be asked about any injuries, health conditions or areas of tension, and the pressure can always be adjusted to what feels right.",
 'acupuncture': "Acupuncture needles are very fine, and most people find treatment far gentler than they expect; many feel deeply relaxed during and after a session.",
 'sound': "Wear comfortable clothes, and bring a blanket or eye mask if you like; most sessions last around an hour and no experience is needed.",
 'yoga': "Arrive a few minutes early for your first class, let the teacher know about any injuries, and do not worry about flexibility: classes are for every level.",
 'spa': "It is a good idea to arrive early, switch off your phone and give yourself time afterwards to rest and drink some water.",
 'reiki': "A typical session lasts 45 to 60 minutes; afterwards people often describe feeling calm, light or simply well rested.",
 'counselling': "Everything shared in a session is treated confidentially, and you can take things at your own pace.",
}
CLOSE = ["Treatments, prices and opening times can change, so please contact them directly or visit their website before booking.",
         "For up-to-date details on sessions, prices and availability, please get in touch with them directly.",
         "Please check with them directly for current services, practitioners and booking options."]

def short_city(loc):
    parts=[p.strip() for p in loc.split(',')]
    for p in parts:
        if p in ('Brighton','London','Manchester','Canterbury','Reading','Preston','Limerick','Pocklington','Hove','Houston','Toronto','San Diego','Boulder','Asheville','Seattle','Santa Fe','Nottingham','Sheffield','Newcastle upon Tyne','York','Oxford','Norwich','Derry','Exeter','Cambridge','Los Angeles','Sedona','Portland','Austin','Leeds','Birmingham','Glasgow','Belfast','Cardiff','Bath','Liverpool','New York','Brooklyn'):
            return p
    return parts[-2] if len(parts)>1 else parts[0]

out=[]
for i,(name,loc,lat,lng,cat,typ,web,fact) in enumerate(ROWS):
    city=short_city(loc)
    if 'Manhattan Beach' in loc or 'Santa Monica' in loc or 'Malibu' in loc: city=loc.split(',')[0]
    if 'Village of Oak Creek' in loc: city='Sedona'
    paras=[fact, city_para(loc), CAT[cat][i%2] + ' ' + FIRST[cat], "The owner can claim this free listing on Awenly Circle to add photos, services, prices and a booking link. " + CLOSE[i%3]]
    content="\n\n".join(f"<p>{p}</p>" for p in paras if p)
    words=len(re.sub('<[^>]+>','',content).split())
    excerpt=re.split(r'(?<=\.)\s',fact)[0]
    seo=f"{name} – {LABEL[cat]} in {city}"
    suf=' Details and how to book on Awenly Circle.'
    base=excerpt.rstrip('.')+'.'
    if len(base)+len(suf)<=158: desc=base+suf
    elif len(base)<=158: desc=base
    else:
        cut=base[:150].rsplit(' ',1)[0].rstrip(',;:')
        desc=cut+'…'
    out.append(dict(name=name,loc=loc,lat=f"{lat:.4f}",lng=f"{lng:.4f}",type=typ,web=web,terms=TERMS[cat],photo=PHOTO[cat],
                    content=content,excerpt=excerpt,seo=seo,desc=desc,email=EMAILS.get(name,('',''))[0],esrc=EMAILS.get(name,('',''))[1],kw=f"{KW[cat]} {city}",words=words))
print(len(out), min(o['words'] for o in out), max(o['words'] for o in out))

def php(v):
    if isinstance(v,list): return 'array('+','.join(str(x) for x in v)+')'
    return "'"+str(v).replace('\\','\\\\').replace("'","\\'")+"'"
lines=["<?php","/**"," * One-time import of directory listings, batch 1 (UK, Northern Ireland, USA)."," * Business listings only, created from public business information, marked unclaimed."," */","defined( 'ABSPATH' ) || exit;","","function awenly_listings_batch1() {","\treturn array("]
for o in out:
    lines.append("\t\tarray( "+", ".join(f"'{k}' => {php(o[k])}" for k in ['name','loc','lat','lng','type','web','terms','photo','excerpt','seo','desc','kw','email','esrc','content'])+" ),")
lines += ["\t);","}",""]
lines.append(open('/home/claude/awenly/tools/batch_runner.php.txt').read())
txt="\n".join(lines).replace('batch1','batch%d'%BATCH).replace('batch 1','batch %d'%BATCH).replace("'_awd_batch'              => 1","'_awd_batch'              => %d"%BATCH)
open('/home/claude/awenly/awenly-child/inc/listings-batch%d.php'%BATCH,'w').write(txt)
