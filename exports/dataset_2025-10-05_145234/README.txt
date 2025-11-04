CERVICAL CANCER LABELED DATASET
================================

Export Date: 2025-10-05 14:52:34
Total Images: 0
Platform: CervixDx AI Platform v1.0

LABEL CATEGORIES:
-----------------
normal            - Normal cervical tissue
cin1              - Cervical Intraepithelial Neoplasia Grade 1
cin2              - Cervical Intraepithelial Neoplasia Grade 2
cin3              - Cervical Intraepithelial Neoplasia Grade 3
invasive_carcinoma - Invasive cervical carcinoma
inadequate        - Inadequate sample quality

FILE STRUCTURE:
---------------
images/           - Directory containing all labeled image files
metadata.csv      - Complete metadata for all images
README.txt        - This file

FILENAME FORMAT:
----------------
Images are named: [label]_[number].[extension]
Example: cin2_0042.jpg

USAGE FOR ML TRAINING:
----------------------
1. Extract this ZIP file
2. Load images from the images/ directory
3. Use metadata.csv for labels and additional features
4. Split data into train/validation/test sets
5. Apply appropriate data augmentation

For questions, contact the pathology team.
